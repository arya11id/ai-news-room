import { Link, usePoll } from '@inertiajs/react'
import { accessMessages } from './accessMessages'

const clock = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
    second: '2-digit', timeZone: 'Asia/Jakarta',
})
const stamp = (value: string | number) => clock.format(new Date(typeof value === 'number' ? value * 1000 : value)) + ' WIB'

export type Timing = {
    manualAt: string | null; refreshable: boolean; automaticAt: string | null; automaticDue: boolean
}

export function RefreshReadiness({ account: a }: { account: Timing }) {
    return <div className="text-sm leading-6">
        {a.manualAt && <p className={a.refreshable ? 'font-bold text-mark' : ''}>
            {a.refreshable ? 'Siap diperbarui manual' : 'Manual mulai ' + stamp(a.manualAt)}
        </p>}
        <p className="text-muted">{a.automaticAt
            ? a.automaticDue ? 'Sudah masuk periode pembaruan otomatis' : 'Otomatis mulai ' + stamp(a.automaticAt)
            : 'Pembaruan otomatis tidak tersedia'}</p>
    </div>
}

const platforms = { instagram: 'Instagram', threads: 'Threads', facebook_page: 'Facebook Pages' }
type Profile = Timing & {
    alias: string | null; media: string | null; primary: boolean
    platform: keyof typeof platforms; username: string | null; id: number; status: string
    configured: boolean; verified: string | null; expires: string | null; grantExpires: string | null
    accessNotice: keyof typeof accessMessages | null; publish: boolean
}
const services = {
    database: 'PostgreSQL', redis: 'Redis', worker: 'Worker', scheduler: 'Scheduler',
    https: 'Callback HTTPS', disk: 'Penyimpanan', backup: 'Backup',
}
const states: Record<string, string> = {
    stopped: 'Dihentikan manual', waiting: 'Menunggu sinyal baru',
    ok: 'Normal', late: 'Terlambat', problem: 'Perlu diperiksa', busy: 'Berjalan', error: 'Gagal diperiksa',
}
type Operations = {
    time: number; manual: boolean
    checks: Partial<Record<keyof typeof services, { state: string; time?: number; free?: number }>>
}
export type OverviewProps = { socialAccounts: Profile[] | null; operations: Operations | null; unread: number }

export function Overview({ socialAccounts: rows, operations, unread }: OverviewProps) {
    usePoll(60000, { only: ['socialAccounts', 'operations', 'unread', 'recentActivity'] })
    return <>
        {rows && <section className="mt-8">
            <div className="flex flex-wrap items-center justify-between gap-x-6 border-y border-rule py-3 font-semibold">
                <h2 className="text-xl">{rows.filter(a => a.configured && a.status.startsWith('connected_')).length} akun terhubung</h2>
                <Link className="inline-flex min-h-11 items-center underline underline-offset-4" href="/social">
                    {rows.filter(a => !a.configured || a.accessNotice || !a.status.startsWith('connected_')).length} perlu perhatian
                </Link>
                <Link className="inline-flex min-h-11 items-center underline underline-offset-4" href="/notifications">{unread} notifikasi belum dibaca</Link>
            </div>
            {!rows.length && <p className="mt-4 text-muted">Belum ada koneksi. Buka Akun Sosial untuk menambahkan akun.</p>}
            {rows.map(a => <article key={a.id} className="grid gap-3 border-b border-rule py-5 text-sm leading-6 md:grid-cols-[1fr_1.5fr_1.5fr]">
                <div className="min-w-0 wrap-anywhere">
                    <h3 className="text-base font-bold">{platforms[a.platform]}</h3>
                    <Link className="inline-flex min-h-11 min-w-11 max-w-full items-center text-mark underline underline-offset-4" href={'/social#account-' + a.id}>{a.username || 'Lihat akun'}</Link>
                    {a.primary && <p className="font-bold text-mark">Akun utama</p>}
                    {(a.alias || a.media) && <p>{[a.alias, a.media].filter(Boolean).join(' · ')}</p>}
                    <p>{a.publish ? 'Perlu persetujuan publikasi' : 'Publikasi terkunci'}</p>
                </div>
                <div className="text-muted">
                    <p>Verifikasi terakhir</p>
                    <p className="text-paper">{a.verified ? stamp(a.verified) : 'Belum diverifikasi'}</p>
                    <p>Akses berakhir {a.expires ? stamp(a.expires) : 'tanpa tanggal tercatat'}</p>
                    {a.grantExpires && <p>Otorisasi sampai {stamp(a.grantExpires)}</p>}
                </div>
                <div>
                    {a.configured ? <RefreshReadiness account={a} /> : <p>Konfigurasi belum aktif</p>}
                    {a.accessNotice && <p className="mt-1 font-semibold">{accessMessages[a.accessNotice]}</p>}
                </div>
            </article>)}
        </section>}
        {operations && <section className="mt-8">
            <h2 className="text-2xl font-bold">Layanan {operations.manual && '· Mode manual'}</h2>
            <p className="mt-1 text-sm text-muted">Diperiksa {stamp(operations.time)}. Pembaruan otomatis memerlukan scheduler dan worker aktif.</p>
            <dl className="mt-4 grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
                {Object.entries(operations.checks).map(([key, check]) => check && <div key={key} className="border-t border-rule py-3">
                    <dt className="font-semibold">{services[key as keyof typeof services]}</dt>
                    <dd className="text-sm text-muted">
                        <span className={check.state === 'ok' ? 'text-mark' : 'text-paper'}>{states[check.state] || 'Belum ada data'}</span>
                        {check.time && ' · ' + stamp(check.time)}
                        {check.free != null && ' · ' + (check.free / 1073741824).toFixed(1) + ' GB tersedia'}
                    </dd>
                </div>)}
            </dl>
            <Link className="inline-flex min-h-11 items-center font-semibold underline underline-offset-4" href="/system">Lihat detail layanan</Link>
        </section>}
    </>
}
