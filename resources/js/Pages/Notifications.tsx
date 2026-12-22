import { Link, router, usePoll } from '@inertiajs/react'
import { AppLayout } from '../Layouts/AppLayout'
import { accessMessages } from '../Components/accessMessages'

const names = { instagram: 'Instagram', threads: 'Threads', facebook_page: 'Facebook Pages' }
const titles = {
    grant: 'Otorisasi segera berakhir', renew: 'Akses segera berakhir', reconnect: 'Akses terputus',
    automatic: 'Pembaruan token terjadwal', verify: 'Verifikasi gagal',
}
type Item = {
    id: number; account: number; platform: keyof typeof names; username: string | null
    kind: keyof typeof titles; created_at: string; resolved_at: string | null; read_at: string | null
}
type Props = { items: Item[]; unread: number; next: string | null; previous: string | null; through: number | null }
const date = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', dateStyle: 'medium', timeStyle: 'short' })
const time = (value: string) => date.format(new Date(value)) + ' WIB'

export default function Notifications({ items, unread, next, previous, through }: Props) {
    usePoll(60000, { only: ['items', 'unread', 'through', 'next', 'previous'] })
    const mark = (id?: number) => router.post(id ? '/notifications/' + id + '/read' : '/notifications/read',
        id ? {} : { through }, { preserveScroll: true })

    return <AppLayout title="Pusat Notifikasi">
        <h1 className="headline">Notifikasi<span className="text-mark">.</span></h1>
        <div className="mt-6 flex flex-wrap items-center justify-between gap-3 border-b border-rule pb-5">
            <p role="status">{unread ? unread + ' peringatan aktif belum dibaca' : 'Tidak ada peringatan aktif yang belum dibaca.'}</p>
            {through && (unread > 0 || items.some(item => !item.read_at)) &&
                <button className="secondary" onClick={() => mark()}>Tandai semua sudah dibaca</button>}
        </div>
        {!items.length && <p className="mt-6 text-muted">Belum ada riwayat peringatan akses akun sosial.</p>}
        <ol className="divide-y divide-rule">
            {items.map(item => <li key={item.id} className="grid gap-4 py-6 md:grid-cols-[13rem_1fr_auto]">
                <div className="text-sm text-muted">
                    <p className={!item.read_at && !item.resolved_at ? 'font-bold text-mark' : ''}>
                        {item.resolved_at ? 'Selesai' : 'Aktif'} · {item.read_at ? 'Sudah dibaca' : 'Belum dibaca'}
                    </p>
                    <time dateTime={item.created_at}>{time(item.created_at)}</time>
                </div>
                <div className="min-w-0">
                    <h2 className="text-xl font-bold wrap-anywhere">{names[item.platform]} · {item.username ?? item.account}</h2>
                    <p className="mt-1 font-semibold">{titles[item.kind]}</p>
                    <p className="mt-1 text-muted">{item.resolved_at ? 'Peringatan berakhir pada ' + time(item.resolved_at) : accessMessages[item.kind]}</p>
                </div>
                <div className="flex flex-wrap items-center gap-x-4 gap-y-2 md:flex-col md:items-end">
                    {!item.read_at && <button className="secondary" onClick={() => mark(item.id)}>Tandai sudah dibaca</button>}
                    {!item.resolved_at && <Link className="inline-flex min-h-11 items-center text-mark" href={'/social#account-' + item.account}>Lihat akun</Link>}
                </div>
            </li>)}
        </ol>
        {(previous || next) && <nav aria-label="Riwayat notifikasi" className="flex gap-4 py-4">
            {previous && <Link href={previous} className="secondary">Lebih baru</Link>}
            {next && <Link href={next} className="secondary">Lebih lama</Link>}
        </nav>}
    </AppLayout>
}
