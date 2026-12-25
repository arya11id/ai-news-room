import { router } from '@inertiajs/react'
import { useEffect, useState } from 'react'

type Backup = {
    state: 'idle' | 'queued' | 'running' | 'completed' | 'failed'
    time: string | null
    archives: { date: number; bytes: number }[]
}

const dateFormat = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta',
})
const sizeFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 })

export function BackupPanel() {
    const [data, setData] = useState<Backup>()
    const [problem, setProblem] = useState('')
    const [refresh, setRefresh] = useState(0)
    const [saving, setSaving] = useState(false)
    const [editing, setEditing] = useState(false)
    const [time, setTime] = useState('')
    const busy = data?.state === 'queued' || data?.state === 'running'

    useEffect(() => {
        const controller = new AbortController()
        let timer: number
        async function load() {
            try {
                const res = await fetch('/backups', {
                    headers: { Accept: 'application/json' }, signal: controller.signal, cache: 'no-store',
                })
                if (!res.ok) throw Error()
                const next: Backup = await res.json()
                if (controller.signal.aborted) return
                setData(next)
                if (next.state === 'queued' || next.state === 'running') timer = window.setTimeout(load, 3000)
            } catch {
                if (!controller.signal.aborted) setProblem('Status cadangan tidak tersedia. Periksa koneksi dan coba lagi.')
            }
        }
        void load()
        return () => { controller.abort(); window.clearTimeout(timer) }
    }, [refresh])

    function reload() {
        setProblem('')
        setRefresh(value => value + 1)
    }

    function submit(schedule?: string | null) {
        setSaving(true)
        setProblem('')
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                if (schedule !== undefined) setEditing(false)
                reload()
            },
            onError: () => setProblem('Permintaan belum berhasil. Periksa status cadangan sebelum mencoba lagi.'),
            onFinish: () => setSaving(false),
        }
        if (schedule === undefined) router.post('/backups', {}, options)
        else router.put('/backups/schedule', { time: schedule }, options)
    }

    return <section className="mt-8 border-t border-rule pt-6" aria-labelledby="backup-heading">
        <h2 id="backup-heading" className="text-xl font-bold">Cadangan</h2>
        <p className="mt-2 text-sm text-muted">ZIP terenkripsi di PC ini memuat database, gambar privat, logo brand, dan riwayat versinya.</p>
        <div className="mt-4 min-h-12 text-sm" aria-live="polite">
            {problem ? <p className="error">{problem}</p>
                : !data ? 'Memuat status cadangan…'
                : data.state === 'queued' ? 'Menunggu worker Redis. Anda boleh meninggalkan halaman ini.'
                : data.state === 'running' ? 'Membuat dan memeriksa arsip…'
                : data.state === 'failed' ? <p className="error">Cadangan gagal. Periksa ruang disk dan layanan PostgreSQL sebelum mencoba lagi.</p>
                : data.archives.length === 0 ? 'Belum ada arsip. Buat cadangan pertama Anda.'
                : <><strong>{data.state === 'completed' ? 'Cadangan berhasil dibuat' : 'Cadangan terakhir'}</strong>
                    <ul>{data.archives.map(({ date, bytes }, index) =>
                        <li key={index} className="flex flex-wrap justify-between gap-x-2 py-1 tabular-nums">
                            <time dateTime={new Date(date * 1000).toISOString()}>{dateFormat.format(date * 1000)} WIB</time>
                            <span className="text-muted">{sizeFormat.format(bytes / 1024)} KiB</span>
                        </li>)}</ul></>}
        </div>
        {problem ? <button className="secondary mt-3" onClick={reload}>Periksa kembali</button>
            : <button className="secondary mt-3 w-full" disabled={!data || saving || busy} onClick={() => submit()}>
                {busy ? 'Cadangan dalam proses' : 'Buat cadangan'}
            </button>}
        {data && <>
            <p className="mt-3 text-sm text-muted">Lokasi arsip <code>storage/app/private/backups</code></p>
            <p className="mt-5 font-semibold">Jadwal harian</p>
            {editing ? <form className="mt-2" onSubmit={event => { event.preventDefault(); submit(time) }}>
                <label htmlFor="backup-time" className="text-sm">Waktu pencadangan (WIB)</label>
                <input type="time" id="backup-time" required className="field mt-2" value={time}
                    onChange={event => setTime(event.target.value)} disabled={saving} />
                <p className="my-2 text-sm text-muted">Pastikan PC menyala, Anda masuk ke Windows, dan EnvKit aktif saat jadwal tiba.</p>
                <div className="flex flex-wrap gap-2">
                    <button className="secondary" disabled={saving}>Simpan jadwal</button>
                    <button className="secondary" type="button" disabled={saving} onClick={() => setEditing(false)}>Batal</button>
                </div>
                {data.time && <button type="button" className="secondary mt-2" disabled={saving} onClick={() => submit(null)}>Nonaktifkan jadwal</button>}
            </form> : <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                <span className="text-sm text-muted">{data.time ? data.time + ' WIB' : 'Belum aktif'}</span>
                <button className="secondary" disabled={saving} onClick={() => { setTime(data.time ?? ''); setEditing(true) }}>
                    {data.time ? 'Ubah jadwal' : 'Atur jadwal'}
                </button>
            </div>}
        </>}
    </section>
}
