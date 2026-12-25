import { Link, router, usePoll } from '@inertiajs/react'
import { useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'
import { accessMessages } from '../Components/accessMessages'
import { RefreshReadiness, type Timing } from '../Components/Overview'

const names = { instagram: 'Instagram', threads: 'Threads', facebook_page: 'Facebook Pages', tiktok: 'TikTok' }
type Key = keyof typeof names
const keys = Object.keys(names) as Key[]
const services = { worker: 'Worker Redis', scheduler: 'Scheduler', https: 'Callback HTTPS' }
const states: Record<string,string> = {
    ok: 'Normal', problem: 'Perlu diperiksa', error: 'Gagal diperiksa', unknown: 'Belum ada data',
    late: 'Sinyal terlambat', waiting: 'Menunggu sinyal baru', stopped: 'Dihentikan manual',
}
const configured = { ready: 'Siap', incomplete: 'Belum lengkap', disabled: 'Nonaktif', deferred: 'Ditunda' }
const review: Record<string,string> = {
    pending: 'Belum dikonfirmasi', submitted: 'Tercatat diajukan', approved: 'Tercatat disetujui', rejected: 'Tercatat ditolak',
}
const tokens: Record<string,string> = {
    stored: 'Tersimpan', no_expiry: 'Tanpa tanggal kedaluwarsa', expiring: 'Segera kedaluwarsa',
    expired: 'Kedaluwarsa', missing: 'Tidak ditemukan', revoked: 'Dicabut', unknown: 'Perlu verifikasi',
}
const connection: Record<string,string> = {
    connected_limited: 'Terhubung', connected_ready: 'Terhubung', revoked: 'Akses dicabut',
    expired: 'Akses kedaluwarsa', degraded: 'Perlu diperiksa',
}
const permissions: Record<Key,string> = {
    instagram: 'Periksa izin profil profesional sesuai metode login Instagram yang digunakan.',
    threads: 'Cocokkan threads_basic dengan akses profil yang didemonstrasikan.',
    facebook_page: 'Periksa pages_show_list, pages_read_engagement dan tugas pengguna pada tiap Halaman.',
    tiktok: 'Lengkapi dokumen developer sebelum melanjutkan konfigurasi Login Kit.',
}
type Account = Timing & {
    id: number; username: string | null; alias: string | null; brand: string | null
    verified: string | null; expires: string | null; grantExpires: string | null
    status: string; tokenStatus: string; accessNotice: keyof typeof accessMessages | null
    abilities: { profile: boolean; publishPermission: boolean }
}
type Platform = {
    configuration: keyof typeof configured; callback: string | null; review: string | null
    connected: number; accounts: Account[]
}
type Report = {
    platforms: Record<Key, Platform>; time: number; manual: boolean; connected: number; autoPublish: boolean
    services: Record<keyof typeof services, { state: string; time?: number }>
}
const clock = new Intl.DateTimeFormat('id-ID', { timeZone:'Asia/Jakarta', day:'numeric', month:'short',
    year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' })
const when = (date:string | number) => clock.format(new Date(typeof date === 'string' ? date : date*1000)) + ' WIB'
const attention = (a:Account) => !!a.accessNotice || !a.verified || !a.abilities.profile || !a.status.startsWith('connected_')
const link = 'inline-flex min-h-11 items-center font-semibold underline underline-offset-4 hover:text-mark'

function AccountLine({ account:a, enabled }: { account: Account; enabled: boolean }) {
    return <li className="grid min-w-0 gap-3 border-t border-rule py-4 text-sm leading-6 md:grid-cols-[1fr_1fr_1.2fr]">
        <div className="min-w-0 wrap-anywhere">
            <Link className={link + ' max-w-full min-w-11 text-base'} href={'/social#account-' + a.id}>
                {a.username || 'Akun #' + a.id}
            </Link>
            <p>{[a.alias, a.brand].filter(Boolean).join(' · ')}</p>
            <p className={attention(a) ? 'font-semibold' : 'text-mark'}>{connection[a.status] ?? 'Belum diketahui'}</p>
            <p className="text-muted">Verifikasi terakhir<br />{a.verified ? when(a.verified) : 'Belum ada'}</p>
        </div>
        <div>
            <p className="font-bold">Token · {tokens[a.tokenStatus] ?? 'Belum diketahui'}</p>
            {a.expires && <p>Berlaku sampai {when(a.expires)}</p>}
            {a.grantExpires && <p>Otorisasi berakhir {when(a.grantExpires)}</p>}
            <p className="text-muted">Izin profil {a.abilities.profile ? 'tercatat' : 'belum terverifikasi'}</p>
            <p className="text-muted">Izin posting {a.abilities.publishPermission ? 'tercatat' : 'belum terverifikasi'}</p>
        </div>
        <div>
            {enabled ? <RefreshReadiness account={a} /> : <p>Periksa konfigurasi sebelum memperbarui akses.</p>}
            {a.accessNotice ? <p className="mt-2 border-l-2 border-mark pl-3">{a.accessNotice === 'automatic'
                ? 'Periksa worker dan scheduler sebelum periode pembaruan berakhir.' : accessMessages[a.accessNotice]}</p>
                : attention(a) && <p>Verifikasi kembali akses profil di Akun Sosial.</p>}
        </div>
    </li>
}

type Diagnostic = {
    platform: Key; kind: 'connection' | 'callback'; account: number | null
    time: number; duration: number; result: string
}
const outcomes: Record<string,string> = {
    expired: 'Akses kedaluwarsa. Hubungkan ulang akun.',
    invalid_token: 'Akses tidak valid. Hubungkan ulang akun.',
    identity_changed: 'Identitas berubah. Periksa akun yang dipilih.',
    missing_permissions: 'Periksa izin akun di Meta.',
    rate_limited: 'Batas permintaan Meta tercapai. Coba lagi nanti.',
    unavailable: 'Koneksi belum dapat dikonfirmasi. Coba lagi nanti.',
    configuration: 'Periksa konfigurasi platform.',
    changed: 'Data akun berubah saat diuji. Ulangi pemeriksaan.',
    callback_failed: 'Respons callback tidak sesuai. Periksa listener dan tunnel.',
}

function DiagnosticLine({ item:d }: {item:Diagnostic}) {
    const callback = d.kind === 'callback'
    return <div className="grid gap-1 border-t border-rule py-3 text-sm md:grid-cols-[1fr_1.4fr_1fr] md:gap-4">
        <strong>{names[d.platform]} · {callback ? 'Callback HTTPS' : 'Akun #' + d.account}</strong>
        <span className={d.result === 'ok' ? 'text-mark' : ''}>{d.result === 'ok'
            ? callback ? 'Callback menolak permintaan kosong dengan benar.' : 'Identitas akun cocok.'
            : outcomes[d.result] ?? outcomes.unavailable}</span>
        <span className="text-muted md:text-right">{when(d.time)} · {d.duration} ms</span>
    </div>
}

function Diagnostics({ platforms, history }: {platforms:Report['platforms']; history:Diagnostic[]}) {
    const [platform, select] = useState<Key>('instagram')
    const [id, choose] = useState('')
    const [running, setRunning] = useState('')
    const [result, show] = useState<Diagnostic | null>(null)
    const [error, warn] = useState('')
    const current = platforms[platform]
    const account = current.accounts.find(a => String(a.id) === id) ?? current.accounts[0]
    const ready = current.configuration === 'ready'
    async function run(kind:Diagnostic['kind']) {
        if (running) return
        setRunning(kind)
        show(null)
        warn('')
        try {
            const csrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))?.slice(11)
            const path = kind === 'callback' ? kind : 'connection/' + account.id
            const response = await fetch('/integrations/diagnostics/' + platform + '/' + path, {
                method:'POST', redirect:'error', headers:{Accept:'application/json','X-XSRF-TOKEN':decodeURIComponent(csrf ?? '')},
            })
            if (!response.ok) {
                warn(response.status === 429 ? 'Terlalu banyak uji. Tunggu satu menit.'
                    : response.status === 409 ? 'Uji yang sama sedang berjalan.'
                    : 'Uji gagal dijalankan. Muat ulang halaman dan periksa akses Anda.')
                return
            }
            show(await response.json())
            router.reload({only:['history','report']})
        } catch {
            warn('Hasil belum diterima. Periksa koneksi dan riwayat sebelum mencoba lagi.')
        } finally {
            setRunning('')
        }
    }
    return <section className="mb-8 border-b border-rule pb-5" aria-labelledby="diagnostics">
        <div className="flex flex-wrap items-center justify-between gap-x-4">
            <h2 id="diagnostics" className="text-2xl font-bold">Diagnostic Center</h2>
            <a className={link} href="/integrations/report" download>Unduh laporan G2 (JSON)</a>
        </div>
        <p className="mb-4 max-w-3xl text-sm leading-6 text-muted">Uji koneksi mencocokkan identitas akun di Meta tanpa memperbarui token. Uji HTTPS mengirim permintaan kosong ke callback platform. Hasil manual terpisah dari pemantauan terjadwal.</p>
        <div className="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_1.3fr_auto_auto]">
            <label className="grid min-w-0 gap-1 text-sm">Platform
                <select className="min-h-11 w-full min-w-0 rounded border border-rule bg-panel px-3" disabled={!!running}
                    value={platform} onChange={e => {select(e.target.value as Key); choose(''); show(null); warn('')}}>
                    {keys.filter(k => k !== 'tiktok').map(k => <option key={k} value={k}>{names[k]}</option>)}
                </select>
            </label>
            <label className="grid min-w-0 gap-1 text-sm">Akun
                <select className="min-h-11 w-full min-w-0 rounded border border-rule bg-panel px-3" disabled={!!running || !account}
                    value={account?.id ?? ''} onChange={e => {choose(e.target.value); show(null); warn('')}}>
                    {!account && <option value="">Belum ada akun</option>}
                    {current.accounts.map(a => <option key={a.id} value={a.id}>{a.alias || a.username || 'Akun'} · #{a.id}</option>)}
                </select>
            </label>
            <button className="secondary" disabled={!!running || !account || !ready} onClick={() => run('connection')}>
                {running === 'connection' ? 'Menguji akun…' : 'Uji koneksi'}
            </button>
            <button className="secondary" disabled={!!running} onClick={() => run('callback')}>
                {running === 'callback' ? 'Menguji HTTPS…' : 'Uji callback HTTPS'}
            </button>
        </div>
        {!ready && <p className="mt-2 text-sm">Konfigurasi {names[platform]} belum siap untuk uji koneksi.</p>}
        <div role="status" className="mt-3">{error || (result && <DiagnosticLine item={result}/>)}</div>
        <details id="diagnostic-history">
            <summary className="flex min-h-11 cursor-pointer items-center font-semibold underline underline-offset-4">Riwayat uji ({history.length})</summary>
            {!history.length ? <p>Belum ada uji manual.</p> : <p className="mb-2 text-sm text-muted">Maksimal 20 hasil terbaru dari semua platform.</p>}
            {history.map((item,i) => <DiagnosticLine key={i} item={item}/>)}
        </details>
    </section>
}

export default function Integrations({ report:r, history }: {report: Report; history: Diagnostic[]}) {
    const [busy, setBusy] = useState(false)
    const [failed, setFailed] = useState(false)
    const [focus, setFocus] = useState(false)
    const only = ['report', 'history', 'unread']
    usePoll(60000, { only, onSuccess: () => setFailed(false), onError: () => setFailed(true) })
    const notices = keys.flatMap(k => r.platforms[k].accounts).filter(attention)
    const operational = r.services.worker.state === 'ok' && r.services.scheduler.state === 'ok'
    const problems = keys.filter(k => {
        const p = r.platforms[k]
        return p.configuration !== 'ready' || !p.connected || p.callback !== 'ok' || p.accounts.some(attention)
    })
    return <AppLayout title="Integration Center">
        <h1 className="headline">Integration Center<span className="text-mark">.</span></h1>
        <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm text-muted">Data lokal per {when(r.time)}. Diperbarui tiap menit.</p>
            <button className="secondary" disabled={busy} onClick={() => {
                setBusy(true)
                router.reload({ only, onSuccess: () => setFailed(false), onError: () => setFailed(true), onFinish: () => setBusy(false) })
            }}>{busy ? 'Memuat…' : 'Muat ulang status'}</button>
        </div>
        {failed && <p role="alert">Pembaruan gagal. Data terakhir tetap ditampilkan.</p>}
        <section className="my-7 grid gap-6 border-y border-rule py-6 md:grid-cols-[1fr_1.3fr]">
            <div>
                <h2 className="text-2xl font-bold">G2 masih terbuka</h2>
                <p className="mt-2"><strong className="text-mark">{r.connected} akun terhubung</strong> · {notices.length} perlu perhatian</p>
                <p className="mt-3 text-sm text-muted">TikTok ditunda. G3 menunggu persetujuan G2. Publikasi terkunci. Publikasi otomatis {r.autoPublish ? 'aktif, periksa konfigurasi' : 'nonaktif'}.</p>
                <a href="#requirements" className={link}>Lihat syarat yang belum selesai</a>
            </div>
            <div>
                <h2 className="font-bold">Layanan OAuth{r.manual && ' · Mode manual'}</h2>
                <dl className="mt-2 divide-y divide-rule">
                    {(Object.keys(services) as (keyof typeof services)[]).map(k => {
                        const s = r.services[k]
                        return <div key={k} className="flex flex-wrap justify-between gap-x-3 py-2 text-sm">
                            <dt>{services[k]}</dt>
                            <dd className={s.state === 'ok' ? 'text-mark' : 'font-semibold'}>{states[s.state] ?? 'Belum diketahui'}</dd>
                            {s.time && <dd className="w-full text-muted md:text-right">{when(s.time)}</dd>}
                        </div>
                    })}
                </dl>
                {!operational && <p className="mt-2 text-sm">Pembaruan otomatis memerlukan worker dan scheduler aktif.
                    {r.manual && <> Periksa dengan <code>newsroom status</code>.</>}</p>}
                <Link href="/system" className={link}>Periksa layanan</Link>
            </div>
        </section>
        <Diagnostics platforms={r.platforms} history={history} />
        <section>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-2xl font-bold">Koneksi platform</h2>
                <button className="secondary" aria-pressed={focus} onClick={() => setFocus(!focus)}>
                    {focus ? 'Tampilkan semua platform' : 'Perlu tindakan (' + problems.length + ')'}
                </button>
            </div>
            <p className="mt-2 text-sm text-muted">Buka platform untuk melihat akun dan persiapan App Review. Filter menandai masalah koneksi, konfigurasi, dan callback. Memuat ulang hanya membaca data lokal.</p>
            <div className="mt-5 divide-y divide-rule border-y border-rule">
                {(focus ? problems : keys).map(k => {
                    const p = r.platforms[k]
                    const deferred = p.configuration === 'deferred'
                    const enabled = p.configuration === 'ready'
                    return <details key={k} className="group">
                        <summary className="cursor-pointer py-5">
                            <span className="inline-grid w-[calc(100%-1.7rem)] grid-cols-1 gap-2 align-top sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1.2fr_1fr]">
                                <span className="text-lg font-bold">{names[k]}<span className="block text-sm font-normal text-muted">App Review · {deferred ? 'Ditunda' : review[p.review ?? ''] ?? 'Belum ada catatan'}</span></span>
                                <span>Konfigurasi<br /><strong className={enabled ? 'text-mark' : ''}>{configured[p.configuration]}</strong></span>
                                <span>Callback HTTPS<br /><strong>{p.callback ? states[p.callback] : 'Belum diuji untuk login'}</strong></span>
                                <span>{p.connected} terhubung<br /><span className="text-muted">{deferred ? 'Menunggu dokumen' : p.accounts.filter(attention).length + ' perlu perhatian'}</span></span>
                            </span>
                        </summary>
                        <div className="pb-6">
                            {!deferred && !enabled && <p className="my-3">Periksa pengaktifan konektor, kredensial aplikasi dan URL callback sebelum login.</p>}
                            {p.callback === 'problem' && <p className="mb-3">Uji callback gagal. Periksa listener dan Cloudflare Tunnel di Status Sistem.</p>}
                            {!deferred && !p.accounts.length && <p className="my-3">Belum ada akun pada konfigurasi ini.</p>}
                            {!!p.accounts.length && <ul>{p.accounts.map(a => <AccountLine key={a.id} account={a} enabled={enabled} />)}</ul>}
                            <h3 className="border-t border-rule pt-4 font-bold">Persiapan App Review</h3>
                            <p className="mt-1 text-sm">{permissions[k]}</p>
                            {!deferred && <>
                                <p className="mt-1 text-sm text-muted">Catatan lokal ini belum dicocokkan dengan dashboard developer.</p>
                                <Link className={link} href="/social">Kelola akun {names[k]}</Link>
                            </>}
                        </div>
                    </details>
                })}
            </div>
        </section>
        <section id="requirements" className="mt-10 scroll-mt-5">
            <h2 className="text-2xl font-bold">Syarat yang belum selesai</h2>
            <div className="mt-5 grid gap-7 md:grid-cols-2">
                <div>
                    <h3 className="font-bold">Bukti pengujian G2</h3>
                    <ul className="mt-3 list-disc space-y-3 pl-5">
                        <li>Verifikasi callback HTTPS dari jaringan independen.</li>
                        {keys.filter(k => k !== 'tiktok' && r.platforms[k].connected < 2).map(k =>
                            <li key={k}>{names[k]} · {r.platforms[k].connected ? 'Uji akun kedua atau catat pengecualian operator.' : 'Hubungkan dan verifikasi akun uji.'}</li>)}
                        <li>Dokumentasikan isolasi antar-akun, pencabutan akses dan pemulihan pada konfigurasi aktif.</li>
                        <li>Buktikan pembaruan otomatis Threads saat token memenuhi syarat.</li>
                        <li>Lengkapi dokumen TikTok, lalu uji login, dua akun dan rotasi token.</li>
                    </ul>
                    <Link href="/activity" className={link}>Tinjau log aktivitas</Link>
                </div>
                <div>
                    <h3 className="font-bold">Persiapan App Review Meta</h3>
                    <ul className="mt-3 list-disc space-y-3 pl-5">
                        <li>Konfirmasi peran, izin minimum, tingkat akses dan status verifikasi bisnis di tiap aplikasi.</li>
                        <li>Setujui kebijakan privasi dan petunjuk penghapusan data. Penerbitan domain menunggu keputusan operator.</li>
                        <li>Siapkan rekaman alur login, langkah pengujian dan alasan penggunaan setiap izin.</li>
                    </ul>
                    <p className="mt-4 text-sm text-muted">Daftar ini mengikuti audit proyek per 23 Desember 2026. Konfirmasi keputusan resmi di dashboard penyedia.</p>
                </div>
            </div>
        </section>
    </AppLayout>
}
