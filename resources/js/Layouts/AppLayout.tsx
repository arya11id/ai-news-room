import { Head, Link, router, usePage } from '@inertiajs/react'
import { type PropsWithChildren, useEffect, useState } from 'react'
import { NotificationBell } from '../Components/NotificationBell'

export type Member = { id: number; name: string; email: string; roles: string[]; brands: boolean; manageTeam: boolean; upload: boolean; backup: boolean; radar?: boolean; system: boolean; social: boolean; activity: boolean }
type Shared = { user: Member | null; notice: string | null; unread: number }

export function AppLayout({ title, children }: PropsWithChildren<{ title: string }>) {
    const { props: { user, notice, unread }, url } = usePage<Shared>()
    const [busy, setBusy] = useState(false)
    const [problem, setProblem] = useState('')
    const date = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', dateStyle: 'full' }).format(new Date())

    useEffect(() => {
        const off = [
            router.on('start', () => { setBusy(true); setProblem('') }),
            router.on('finish', () => setBusy(false)),
            router.on('networkError', event => {
                event.preventDefault()
                setProblem('Koneksi terputus. Periksa jaringan lalu coba lagi.')
            }),
            router.on('httpException', event => {
                event.preventDefault()
                const status = event.detail.response.status
                setProblem(status === 429 ? 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.'
                    : status === 419 ? 'Sesi berakhir. Muat ulang halaman untuk masuk kembali.'
                    : status === 403 ? 'Akses ditolak. Hubungi admin untuk memeriksa peran Anda.'
                    : 'Permintaan gagal. Muat ulang halaman dan coba lagi.')
            }),
        ]
        return () => off.forEach(dispose => dispose())
    }, [])

    return <div className="mx-auto flex min-h-dvh max-w-7xl flex-col px-5 sm:px-10 lg:px-16">
        <Head title={title} />
        <header className="flex flex-wrap items-center justify-between gap-x-5 gap-y-3 border-b border-rule py-5 sm:py-7">
            <span className="font-display text-2xl uppercase">AI Newsroom</span>
            {user ? <>
                <nav aria-label="Menu redaksi" className="order-last flex w-full flex-wrap gap-x-6 sm:order-none sm:w-auto">
                    {([['/', 'Ruang Redaksi'], ...(user.radar ? [['/radar', 'Radar Berita']] : []), ...(user.radar && user.roles.some(role=>['Admin','Social Media'].includes(role)) ? [['/pipeline','Antrean Berita']] : []), ...(user.social ? [['/social', 'Akun Sosial']] : []), ...(user.brands ? [['/brands', 'Profil Brand']] : []), ...(user.activity ? [['/activity', 'Aktivitas']] : []), ...(user.manageTeam ? [['/team', 'Tim & Akses']] : []), ...(user.system ? [['/agents', 'Agen Hermes'], ['/news-sources', 'Sumber RSS'], ['/integrations', 'Integrasi'], ['/system', 'Status Sistem']] : [])]).map(([href, label]) =>
                        <Link key={href} href={href} aria-current={url.split('?')[0] === href ? 'page' : undefined}
                            className="inline-flex min-h-11 items-center border-b-2 border-transparent text-muted aria-[current=page]:border-mark aria-[current=page]:font-bold aria-[current=page]:text-paper">{label}</Link>)}
                </nav>
                <div className="flex items-center gap-3">
                    {user.social && <NotificationBell unread={unread} current={url.startsWith('/notifications')} />}
                    <button className="secondary" disabled={busy} onClick={() => router.post('/logout')}>Keluar</button>
                </div>
            </> : <span className="text-sm text-muted">{date}</span>}
        </header>
        <div role="status" className="min-h-9 pt-3 text-sm text-muted">{busy ? 'Memproses permintaan…' : notice}</div>
        {problem && <p role="alert" className="py-2 text-danger">{problem}</p>}
        <main className="flex flex-1 flex-col py-7 sm:py-12">{children}</main>
        <footer className="flex flex-wrap justify-between gap-3 border-t border-rule py-5 text-sm text-muted">
            <span>AI Newsroom · Internal redaksi</span>
            {user && <span>{date}</span>}
        </footer>
    </div>
}
