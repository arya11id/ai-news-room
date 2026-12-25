import { Overview, type OverviewProps } from '../Components/Overview'
import { Link, useForm } from '@inertiajs/react'
import { ActivityList, type Entry } from './Activity'
import { useRef } from 'react'
import { BackupPanel } from '../Components/BackupPanel'
import { AppLayout, type Member } from '../Layouts/AppLayout'

type Upload = { id: number; created_at: string }

export default function Dashboard({ user, uploads, recentActivity, ...overview }: OverviewProps & { user: Member; uploads: Upload[]; recentActivity?: Entry[] }) {
    const form = useForm<{ image: File | null }>({ image: null })
    const file = useRef<HTMLInputElement>(null)
    return <AppLayout title="Ruang Redaksi">
        <h1 className="headline">Ruang Redaksi<span className="text-mark">.</span></h1>
        <Overview {...overview} />
        <div className="mt-9 grid gap-12 border-t border-rule pt-8 md:grid-cols-[2fr_1fr]">
            <section className="min-w-0">
                {user.upload ? <>
                    <h2 className="text-2xl font-bold">Gambar privat</h2>
                    <p className="mt-2 text-muted">Hanya Anda yang bisa mengunduh gambar di sini.</p>
                    <Link href="/media-trial" className="mt-3 inline-flex min-h-11 items-center text-mark underline">Uji kesiapan media untuk akun sosial</Link>
                    <form className="my-7" onSubmit={event => {
                        event.preventDefault()
                        form.post('/media', { onSuccess: () => {
                            form.reset()
                            if (file.current) file.current.value = ''
                        } })
                    }}>
                        <label className="block font-semibold" htmlFor="image">Pilih gambar</label>
                        <p id="limits" className="mt-1 text-sm text-muted">JPG, PNG, atau WebP. Maksimal 5 MB dan 6000 piksel per sisi.</p>
                        <div className="mt-3 flex flex-col gap-3 lg:flex-row">
                            <input id="image" ref={file} type="file" accept="image/jpeg,image/png,image/webp" required
                                aria-describedby="limits" className="field flex-1 cursor-pointer py-0 file:mr-3 file:min-h-12 file:font-semibold hover:file:underline"
                                onChange={event => form.setData('image', event.target.files?.[0] ?? null)} />
                            <button className="action" disabled={form.processing}>{form.processing ? 'Mengunggah…' : 'Unggah gambar'}</button>
                        </div>
                        {form.errors.image && <p className="error" role="alert">{form.errors.image}</p>}
                    </form>
                    <h3 className="mb-3 font-semibold">Unggahan terbaru</h3>
                    {uploads.length === 0 && <p className="border-t border-rule py-5 text-muted">Belum ada gambar. Pilih berkas di atas untuk mengunggahnya.</p>}
                    <ul>{uploads.map(upload => <li className="flex flex-wrap items-center justify-between gap-3 border-t border-rule py-3" key={upload.id}>
                        <div>Gambar #{upload.id}<time className="block text-sm text-muted" dateTime={upload.created_at}>{new Date(upload.created_at).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' })} WIB</time></div>
                        <a className="secondary" href={'/media/' + upload.id} aria-label={'Unduh gambar ' + upload.id}>Unduh</a>
                    </li>)}</ul>
                </> : <>
                    <h2 className="text-2xl font-bold">Akses baca</h2>
                    <p className="mt-2 text-muted">Belum ada materi untuk ditinjau. Hubungi admin jika Anda perlu mengunggah gambar.</p>
                </>}
            </section>
            <section className="min-w-0 border-t border-rule pt-6 md:border-t-0 md:border-l md:pt-0 md:pl-8">
                <h2 className="text-xl font-bold">Akun Anda</h2>
                <p className="mt-4 font-semibold">{user.name}</p>
                <p className="text-muted">{user.email}</p>
                <dl className="mt-6 space-y-4">
                    <div><dt className="text-sm text-muted">Peran redaksi</dt><dd>{user.roles.join(', ') || 'Belum ditetapkan'}</dd></div>
                    <div><dt className="text-sm text-muted">Publikasi otomatis</dt><dd>Nonaktif</dd></div>
                </dl>
                {user.backup && <BackupPanel />}
            </section>
        </div>
        {user.activity && recentActivity && <section className="mt-10">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-2xl font-bold">Aktivitas terbaru</h2>
                <Link href="/activity" className="inline-flex min-h-11 items-center text-mark underline">Lihat semua aktivitas</Link>
            </div>
            {recentActivity.length ? <ActivityList entries={recentActivity}/> : <p>Belum ada aktivitas tercatat.</p>}
        </section>}
    </AppLayout>
}
