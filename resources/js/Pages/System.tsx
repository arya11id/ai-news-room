import { useEffect, useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'

const names = {
    database: 'PostgreSQL', redis: 'Redis', worker: 'Worker Redis', scheduler: 'Scheduler',
    queue: 'Antrean', failed: 'Pekerjaan gagal', disk: 'Disk penyimpanan', backup: 'Cadangan', https: 'Callback HTTPS',
}
const states = { stopped: 'Dihentikan manual', waiting: 'Menunggu sinyal baru', ok: 'Normal', unknown: 'Belum ada data', late: 'Terlambat', busy: 'Dalam proses', problem: 'Perlu perhatian', error: 'Gagal diperiksa' }
type Key = keyof typeof names
type State = keyof typeof states
type Size = { pending: number; delayed: number; reserved: number }
type Check = {
    state: State; time?: number | null; count?: number; free?: number; total?: number
    daily?: string | null; failed?: string[]; queues?: Record<string, Size>
}
type Report = {
    time: number; checks: Record<Key, Check>
    events: { key: Key; state: State; time: number }[] | null
}

const fmt = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta' })
const stamp = (seconds: number) => fmt.format(seconds * 1000) + ' WIB'
const size = (bytes: number) => (bytes / 2 ** 30).toLocaleString('id-ID', {maximumFractionDigits: 1}) + ' GiB'
const warn = (s: State) => ['problem', 'error', 'late'].includes(s)

function detail(key: Key, check: Check) {
    if (check.state === 'stopped') return 'Jalankan newsroom start untuk mengaktifkan layanan lokal.'
    if (check.state === 'waiting') return 'Belum ada pemeriksaan sejak layanan dimulai.'
    if (check.state === 'error') return 'Periksa layanan di EnvKit lalu coba lagi.'
    const last = check.time ? stamp(check.time) : null
    switch (key) {
        case 'database': return check.state === 'ok' ? 'Kueri uji berhasil.' : 'Periksa koneksi database.'
        case 'redis': return check.state === 'ok' ? 'Redis menjawab PING.' : 'Periksa koneksi Redis.'
        case 'worker': return last ? 'Job uji selesai pada ' + last : 'Menunggu job uji di antrean default.'
        case 'scheduler': return last ? 'Aktivitas terakhir pada ' + last : 'Menunggu jadwal menit berikutnya.'
        case 'queue': return 'Jumlah pekerjaan per antrean Redis.'
        case 'failed': return check.count + ' pekerjaan tercatat di tabel failed_jobs.'
        case 'disk': return check.total && check.free !== undefined
            ? size(check.free) + ' tersedia dari ' + size(check.total) + (check.state === 'problem' ? '. Periksa izin tulis dan ruang kosong.' : '')
            : 'Kapasitas belum diketahui.'
        case 'backup': return (last ? 'Arsip terakhir pada ' + last : 'Belum ada arsip.') + (check.daily ? ' · Setiap hari pukul ' + check.daily + ' WIB' : ' · Jadwal nonaktif')
        case 'https': return last ? (check.failed?.length ? 'Periksa ' + check.failed.join(', ') : 'Empat callback menolak permintaan kosong sesuai harapan') + ' · ' + last : 'Menunggu pemeriksaan lima menit sekali.'
    }
}

export default function System() {
    const [data, setData] = useState<Report>()
    const [loading, setLoading] = useState(true)
    const [error, setError] = useState('')
    const [refresh, setRefresh] = useState(0)
    useEffect(() => {
        const controller = new AbortController()
        let timer: number
        async function load() {
            setLoading(true)
            try {
                const res = await fetch('/system/status', {
                    cache: 'no-store', headers: { Accept: 'application/json' },
                    signal: AbortSignal.any([controller.signal, AbortSignal.timeout(15000)]),
                })
                if (res.status === 401 || res.status === 403) {
                    setData(undefined)
                    setError('Sesi atau izin berubah. Masuk kembali sebagai Admin.')
                    return
                }
                if (!res.ok) throw Error()
                const report: Report = await res.json()
                if (!report.checks || !report.time) throw Error()
                if (!controller.signal.aborted) {
                    setData(report)
                    setError('')
                }
            } catch {
                if (!controller.signal.aborted) setError('Pembaruan gagal. Periksa koneksi dan EnvKit. Waktu di bawah menunjukkan hasil terakhir yang tersedia.')
            } finally {
                if (!controller.signal.aborted) {
                    setLoading(false)
                    timer = window.setTimeout(load, 30000)
                }
            }
        }
        void load()
        return () => { controller.abort(); window.clearTimeout(timer) }
    }, [refresh])

    return <AppLayout title="Status Sistem">
        <div className="flex flex-wrap items-center justify-between gap-5">
            <h1 className="headline">Status Sistem<span className="text-mark">.</span></h1>
            <button className="action" disabled={loading} onClick={() => setRefresh(n => n + 1)}>
                {loading ? 'Memeriksa…' : 'Periksa ulang'}
            </button>
        </div>
        <p className="mt-4 min-h-6 text-sm text-muted" aria-live="polite">
            {data ? 'Hasil ' + stamp(data.time) + ' · Pembaruan otomatis setiap 30 detik' : loading ? 'Memuat pemeriksaan layanan…' : 'Belum ada hasil.'}
        </p>
        {error && <p className="error" role="alert">{error}</p>}
        {data && <div className="mt-8 grid gap-10 border-t border-rule pt-7 lg:grid-cols-[2fr_1fr]">
            <section className="min-w-0">
                <h2 className="text-2xl font-bold">Layanan redaksi</h2>
                <dl className="mt-4 divide-y divide-rule">
                    {(Object.keys(names) as Key[]).map(key => {
                        const check = data.checks[key]
                        return <div key={key} className="grid gap-1 py-4 sm:grid-cols-[10rem_1fr]">
                            <dt className="font-semibold">{names[key]}</dt>
                            <dd className="min-w-0">
                                <strong className={warn(check.state) ? 'text-danger' : ''}>{states[check.state]}</strong>
                                <p className="mt-1 text-sm text-muted">{detail(key, check)}</p>
                                {check.queues && <table className="mt-3 w-full text-right text-sm tabular-nums">
                                    <caption className="sr-only">Pekerjaan Redis per antrean</caption>
                                    <thead><tr><th scope="col" className="text-left">Nama</th><th scope="col">Siap</th><th scope="col">Tunda</th><th scope="col">Proses</th></tr></thead>
                                    <tbody>{Object.entries(check.queues).map(([name, row]) => <tr key={name}>
                                        <th scope="row" className="py-1 text-left font-normal">{name}</th>
                                        <td>{row.pending}</td><td>{row.delayed}</td><td>{row.reserved}</td>
                                    </tr>)}</tbody>
                                </table>}
                            </dd>
                        </div>
                    })}
                </dl>
            </section>
            <section className="min-w-0 border-t border-rule pt-6 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8">
                <h2 className="text-xl font-bold">Riwayat gangguan</h2>
                {data.events === null ? <p className="mt-3 text-danger">Riwayat tidak tersedia. Periksa penyimpanan lokal.</p>
                    : !data.events.length ? <p className="mt-3 text-muted">Belum ada gangguan yang tercatat.</p>
                    : <ol className="mt-4 divide-y divide-rule">{data.events.map((event, i) =>
                        <li key={i} className="py-3">
                            <time className="text-sm text-muted" dateTime={new Date(event.time * 1000).toISOString()}>{stamp(event.time)}</time>
                            <p>{names[event.key]} · {event.state === 'ok' ? 'Pulih' : states[event.state]}</p>
                        </li>)}</ol>}
                <p className="mt-6 border-t border-rule pt-4 text-sm text-muted">Worker dan scheduler diperiksa setiap menit. Callback HTTPS diperiksa setiap lima menit tanpa login sosial.</p>
            </section>
        </div>}
    </AppLayout>
}
