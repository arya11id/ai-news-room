import { router, usePage } from '@inertiajs/react'
import { VerificationToast } from '../Components/VerificationToast'
import { useEffect, useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'
import { accessMessages } from '../Components/accessMessages'

const labels: Record<string, string> = {
    connected_limited: 'Terhubung', connected_ready: 'Terhubung', disconnected: 'Terputus', expired: 'Akses kedaluwarsa',
    revoked: 'Akses dicabut', degraded: 'Perlu diperiksa',
}
const tokenLabels = {
    stored: 'Tersimpan', no_expiry: 'Tanpa tanggal kedaluwarsa', expiring: 'Segera kedaluwarsa',
    expired: 'Kedaluwarsa', missing: 'Tidak ditemukan', revoked: 'Dicabut',
    disconnected: 'Dihapus saat koneksi diputus', unknown: 'Perlu verifikasi',
}
const taskLabels: Record<string, string> = {
    MANAGE: 'Mengelola Halaman', CREATE_CONTENT: 'Membuat konten', MODERATE: 'Memoderasi komentar',
    MESSAGING: 'Mengelola pesan', ADVERTISE: 'Mengelola iklan', ANALYZE: 'Melihat statistik',
    MANAGE_LEADS: 'Mengelola calon pelanggan',
}
const reasons = {
    previous: 'Konfigurasi login ini sudah diganti.',
    connection: 'Periksa koneksi dan verifikasi ulang akun.',
    permission_missing: 'Izin posting belum tercatat.',
    task_missing: 'Akses membuat konten di Halaman belum tercatat.',
    unverified: 'Izin posting tercatat. Kemampuan menerbitkan belum diuji.',
}
type Account = {
    accessNotice: keyof typeof accessMessages | null
    id: number; username: string | null; platform: 'instagram' | 'threads' | 'facebook_page'
    previousLogin: boolean; status: string; verified: string | null; tasks: string[]
    tokenStatus: keyof typeof tokenLabels; expires: string | null; grantExpires: string | null
    authorizationSoon: boolean; refreshable: boolean
    abilities: { profile: boolean; insights: boolean; publishPermission: boolean }
    publication: keyof typeof reasons
}
type Props = {
    accounts: Account[]
    choices: { id: string; username: string }[]
    threadsChoices: { id: string; username: string }[]
    pageChoices: { id: string; username: string; tasks: string[] }[]
    providers: Record<Account['platform'], { configured: boolean; direct?: boolean; unified?: boolean }>
    connect: boolean
    disconnect: boolean
}
const format = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
const time = (stamp: string) => format.format(new Date(stamp)) + ' WIB'

function AccessDetails({ account: a }: { account: Account }) {
    const page = a.platform === 'facebook_page'
    const attention = !['stored', 'no_expiry', 'disconnected'].includes(a.tokenStatus)
    const permissions = [
        a.abilities.profile && (page ? 'Informasi Halaman' : 'Informasi profil'),
        a.abilities.insights && 'Statistik',
        a.abilities.publishPermission && 'Izin posting',
    ].filter(Boolean)
    return <>
        <dl className="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
            <div>
                <dt className="text-muted">Token akses</dt>
                <dd className={attention ? 'font-bold text-danger' : 'font-semibold'}>{tokenLabels[a.tokenStatus]}</dd>
                {a.expires && <dd className="text-muted">{page ? 'Batas akses pengguna' : 'Batas token'}<br />{time(a.expires)}</dd>}
                {a.grantExpires && a.status !== 'disconnected' && <dd className={a.authorizationSoon ? 'mt-2 text-danger' : 'mt-2 text-muted'}>
                    {a.authorizationSoon ? 'Segera perbarui otorisasi' : 'Batas otorisasi'}<br />{time(a.grantExpires)}
                </dd>}
            </div>
            <div>
                <dt className="text-muted">Izin yang tercatat</dt>
                <dd className="font-semibold">{permissions.join(' · ') || 'Tidak ada izin aktif yang terkonfirmasi'}</dd>
                {a.verified && <dd className="mt-2 text-muted">Verifikasi terakhir<br />{time(a.verified)}</dd>}
            </div>
        </dl>
        <div className="mt-4 border-l-2 border-mark bg-panel px-4 py-3 text-sm">
            <strong>Publikasi belum siap</strong>
            <p className="mt-1 text-muted">{reasons[a.publication]}</p>
        </div>
        {page && !!a.tasks?.length && <details className="mt-2 text-sm">
            <summary className="min-h-11 cursor-pointer py-3 font-semibold">Tugas Halaman ({a.tasks.length})</summary>
            <p className="mb-2 text-muted">Tugas ini diberikan Facebook kepada pengelola Halaman. Akses aplikasi mengikuti izin di atas.</p>
            <ul className="list-inside list-disc text-muted">{a.tasks.map(task => <li key={task}>{taskLabels[task] ?? task}</li>)}</ul>
        </details>}
    </>
}

export default function Social({ accounts, choices, threadsChoices, pageChoices = [], providers, connect, disconnect }: Props) {
    const [pages, setPages] = useState<string[]>([])
    const [busy, setBusy] = useState(false)
    const [query, setQuery] = useState('')
    const [selected, setSelected] = useState<string[]>([])
    const [confirm, setConfirm] = useState<number>()
    const ready = providers.instagram.configured
    const verified = usePage().flash?.verified
    const [warningsOnly, setWarningsOnly] = useState(false)
    const warnings = accounts.filter(a => a.accessNotice && !a.previousLogin)
    const filtered = warningsOnly && warnings.length > 0
    const visible = (filtered ? warnings : accounts).filter(a => (a.username ?? '').toLowerCase().includes(query.trim().replace(/^@/, '').toLowerCase()))
        .sort((a,b) => Number(a.previousLogin) - Number(b.previousLogin))

    function send(path: string, data: Record<string, string | string[]> = {}, remove = false) {
        setBusy(true)
        router.visit('/api/social/' + path, {
            method: remove ? 'delete' : 'post', data, preserveScroll: false, preserveState: false,
            onFinish: () => setBusy(false),
        })
    }

    useEffect(() => {
        const params = new URLSearchParams(window.location.hash.slice(1))
        const platform = params.has('facebook_ticket') ? 'facebook_page' : params.has('threads_ticket') ? 'threads' : 'instagram'
        const ticket = params.get({ facebook_page: 'facebook_ticket', threads: 'threads_ticket', instagram: 'ticket' }[platform])
        if (ticket === null) return
        window.history.replaceState(window.history.state, '', '/social')
        if (providers[platform].configured && connect && /^[a-f0-9]{64}$/.test(ticket)) send(platform + '/finish', { ticket })
    }, [providers, connect])

    return <AppLayout title="Akun Sosial">
        {typeof verified === 'string' && <VerificationToast message={verified} />}
        <h1 className="headline">Akun Sosial<span className="text-mark">.</span></h1>
        <div className="mt-7 grid gap-8 border-t border-rule pt-7 lg:grid-cols-[1fr_2fr]">
            <section className="min-w-0">
                <h2 className="text-2xl font-bold">Instagram</h2>
                <p className="mt-3 max-w-md text-muted">{providers.instagram.unified
                    ? 'Pilih Instagram di layar login Meta, lalu pilih portofolio bisnis dan akun profesional. Tidak perlu Halaman Facebook.'
                    : providers.instagram.direct
                    ? 'Masuk langsung dengan akun Instagram Bisnis atau Kreator. Tidak perlu menautkan Halaman Facebook.'
                    : 'Gunakan akun profesional yang terhubung ke Halaman Facebook.'}</p>
                {connect && !ready && <p className="mt-4 border-l-2 border-mark pl-4">Konfigurasi Meta belum lengkap. Periksa pengaturan aplikasi dan callback HTTPS sebelum menghubungkan akun.</p>}
                {connect && ready && !choices.length && <button className="action mt-5" disabled={busy} onClick={() => send('instagram/connect')}>Hubungkan Instagram</button>}
                <h2 className="mt-7 border-t border-rule pt-6 text-2xl font-bold">Threads</h2>
                <p className="mt-3 text-muted">Hubungkan satu profil setiap kali masuk ke Threads.</p>
                {connect && !providers.threads.configured && <p className="mt-3 text-muted">Koneksi Threads belum aktif.</p>}
                {connect && providers.threads.configured && !threadsChoices.length && <button className="action mt-5" disabled={busy} onClick={() => send("threads/connect")}>Hubungkan Threads</button>}
                <h2 className="mt-7 border-t border-rule pt-6 text-2xl font-bold">Facebook Pages</h2>
                <p className="mt-3 text-muted">Masuk ke Facebook untuk memilih satu atau beberapa Halaman yang Anda kelola.</p>
                {connect && !providers.facebook_page?.configured && <p className="mt-3 text-muted">Koneksi Facebook Pages belum aktif.</p>}
                {connect && providers.facebook_page?.configured && !pageChoices.length && <button className="action mt-5" disabled={busy} onClick={() => send('facebook_page/connect')}>Hubungkan Facebook Pages</button>}
                {!connect && <p className="mt-4 text-muted">Hubungi Admin untuk mengubah koneksi.</p>}
                <p className="mt-6 text-sm text-muted">Publikasi otomatis nonaktif. Setiap konten memerlukan persetujuan editor.</p>
            </section>
            <section className="min-w-0 border-t border-rule pt-6 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0">
                {connect && pageChoices.length > 0 && <fieldset disabled={busy} className="mb-7 min-w-0 border-b border-rule pb-6">
                    <legend className="text-xl font-bold">Pilih Halaman Facebook</legend>
                    {pageChoices.map(page => <label key={page.id} className="mt-3 flex items-center gap-3 rounded-lg border border-rule p-3 has-checked:border-mark">
                        <input type="checkbox" className="size-11 shrink-0 accent-mark" checked={pages.includes(page.id)}
                            onChange={e => setPages(e.target.checked ? [...pages, page.id] : pages.filter(id => id !== page.id))} />
                        <span className="min-w-0"><strong>{page.username}</strong>
                            <span className="block text-sm text-muted">ID {page.id}</span>
                            <span className="block text-sm text-muted">{page.tasks.map(task => taskLabels[task] ?? task).join(' · ') || 'Tugas belum tersedia'}</span>
                        </span>
                    </label>)}
                    <button type="button" className="action mt-4" disabled={busy || !pages.length}
                        onClick={() => send('facebook_page/select', { accounts: pages })}>Simpan Halaman ({pages.length})</button>
                </fieldset>}
                {connect && threadsChoices.map(choice => <div key={choice.id} className="mb-6">
                    <p className="break-all">Threads @{choice.username}</p>
                    <button className="action mt-3" disabled={busy} onClick={() => send("threads/select", { accounts: [choice.id] })}>Simpan akun Threads</button>
                </div>)}
                {choices.length > 0 && connect && <fieldset className="mb-7 border-b border-rule pb-6" disabled={busy}>
                    <legend className="text-xl font-bold">Pilih akun Instagram</legend>
                    {choices.map(choice => <label key={choice.id} className="mt-2 flex cursor-pointer items-center gap-3">
                        <input type="checkbox" className="size-11 shrink-0 accent-mark" checked={selected.includes(choice.id)}
                            onChange={e => setSelected(e.target.checked ? [...selected, choice.id] : selected.filter(id => id !== choice.id))} />
                        @{choice.username}
                    </label>)}
                    <button className="action mt-4" disabled={busy || !selected.length} onClick={() => send('instagram/select', { accounts: selected })}>Simpan pilihan</button>
                </fieldset>}
                <h2 className="text-xl font-bold">Daftar akun</h2>
                {warnings.length > 0 && <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-l-2 border-mark pl-4">
                    <p role="status">{warnings.length} akun memiliki peringatan akses.</p>
                    <button className="secondary" onClick={() => { setQuery(''); setWarningsOnly(!filtered) }}>
                        {filtered ? 'Tampilkan semua akun' : 'Lihat peringatan'}
                    </button>
                </div>}
                {!accounts.length ? <p className="mt-3 text-muted">Belum ada akun sosial yang terhubung.</p> : <>
                    <p className="mt-2 text-sm text-muted">Status berdasarkan pemeriksaan terakhir. Gunakan Verifikasi untuk memeriksa akses terbaru.</p>
                    <label htmlFor="account-search" className="mt-5 block text-sm">Cari nama pengguna atau Halaman</label>
                    <input id="account-search" type="search" className="field mt-2" value={query} onChange={e => setQuery(e.target.value)} />
                    {!visible.length && <p role="status" className="mt-4">Tidak ada akun yang cocok.</p>}
                    <ul className="mt-3 divide-y divide-rule">{visible.map(a => {
                        const threads = a.platform === 'threads'
                        const page = a.platform === 'facebook_page'
                        const configured = providers[a.platform]?.configured && !a.previousLogin
                        const path = (a.platform === 'instagram' ? '' : a.platform + '/') + 'accounts/' + a.id
                        const active = a.status !== 'disconnected'
                        return <li id={'account-' + a.id} key={a.id} className="py-6">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h3 className="text-lg font-bold">{page ? 'Facebook · ' : threads ? 'Threads @' : 'Instagram @'}{a.username ?? a.id}</h3>
                                <span className={a.previousLogin ? 'text-muted' : a.status.startsWith('connected_') ? 'font-semibold text-mark' : 'text-danger'}>{a.previousLogin ? 'Koneksi lama' : labels[a.status] ?? 'Perlu diperiksa'}</span>
                            </div>
                            {a.previousLogin ? <p className="mt-2 text-sm text-muted">Konfigurasi login lama tersimpan. Koneksi ini tidak digunakan untuk publikasi.</p> : <AccessDetails account={a} />}
                            {!a.previousLogin && a.accessNotice && <p className="mt-4 border-l-2 border-mark pl-3 text-sm">
                                {!configured ? 'Konfigurasi koneksi belum aktif. Hubungi Admin.' : accessMessages[a.accessNotice]}
                            </p>}
                            {confirm === a.id ? <div className="mt-4">
                                <p>Putuskan koneksi lokal {page ? '' : '@'}{a.username}? Izin aplikasi di Meta tetap berlaku.</p>
                                <div className="mt-3 flex flex-wrap gap-3">
                                    <button className="secondary" disabled={busy} onClick={() => setConfirm(undefined)}>Batal</button>
                                    <button className="secondary text-danger" disabled={busy} onClick={() => send(path, {}, true)}>Ya, putuskan</button>
                                </div>
                            </div> : <div className="mt-4 flex flex-wrap gap-3">
                                {connect && configured && active && <button className="secondary" disabled={busy} onClick={() => send(path + '/verify')}>Verifikasi</button>}
                                {connect && configured && <button className="secondary" disabled={busy} onClick={() => send(path + '/reconnect')}>Hubungkan ulang</button>}
                                {connect && configured && threads && a.refreshable && <button className="secondary" disabled={busy} onClick={() => send(path + "/refresh")}>Perbarui akses</button>}
                                {disconnect && active && !a.previousLogin && <button className="secondary" disabled={busy} onClick={() => setConfirm(a.id)}>Putuskan</button>}
                            </div>}
                        </li>
                    })}</ul>
                </>}
            </section>
        </div>
    </AppLayout>
}
