import { Link } from '@inertiajs/react'
import { useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'

type Upload = { id: number; created_at: string }
type Account = { id: number; platform: string; username: string | null; alias: string | null
    status: string; publication: string; abilities: { publishPermission: boolean } }
type Result = { image: { width: number; height: number; mime: string }
    accounts: { id: number; platform: string; status: string; permission: boolean }[]; message: string }
const platforms = [
    ['instagram', 'Instagram'], ['threads', 'Threads'], ['facebook_page', 'Facebook Pages'],
] as const
const reason: Record<string,string> = {
    permission_missing: 'Izin posting belum tersedia. Hubungkan ulang setelah izin Meta ditambahkan.',
    connection: 'Koneksi akun perlu diperiksa.', task_missing: 'Periksa tugas CREATE_CONTENT, MANAGE dan MODERATE di Halaman.',
    allowed: 'Akses publikasi terverifikasi. Publikasi otomatis tetap nonaktif.',
    blocked: 'Periksa izin publikasi di Meta, lalu hubungkan ulang dan pilih Verifikasi.',
    exhausted: 'Kuota publikasi habis. Verifikasi ulang setelah kuota tersedia.',
    unverified: 'Izin tercatat. Pengiriman nyata belum diverifikasi.', previous: 'Konfigurasi login lama.',
}

export default function MediaTrial({ uploads, accounts }: { uploads: Upload[]; accounts: Account[] }) {
    const [upload, setUpload] = useState(uploads[0]?.id ?? 0)
    const [selected, setSelected] = useState<Record<string,number>>({})
    const [busy, setBusy] = useState(false)
    const [message, setMessage] = useState('')
    const [result, setResult] = useState<Result | null>(null)
    async function check() {
        setBusy(true); setMessage(''); setResult(null)
        try {
            const csrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))?.slice(11)
            const response = await fetch('/media-trial/check', { method: 'POST',
                headers: { 'Accept':'application/json', 'Content-Type':'application/json',
                    'X-XSRF-TOKEN':decodeURIComponent(csrf ?? '') },
                body: JSON.stringify({ upload, accounts: Object.values(selected).filter(Boolean) }),
            })
            if (!response.ok) { setMessage(response.status === 422 ? 'Periksa pilihan akun dan gunakan gambar JPG atau PNG.'
                : response.status === 429 ? 'Terlalu banyak pemeriksaan. Tunggu sebentar.'
                : 'Pemeriksaan gagal. Muat ulang dan coba lagi.'); return }
            setResult(await response.json())
        } catch { setMessage('Koneksi ke aplikasi terputus. Coba lagi setelah layanan aktif.') }
        finally { setBusy(false) }
    }
    return <AppLayout title="Uji media sosial">
        <h1 className="headline">Uji media sosial<span className="text-mark">.</span></h1>
        <p className="mt-4 max-w-3xl text-muted">Pilih gambar privat dan akun tujuan. Pemeriksaan ini membaca format dan izin tanpa mengirim media ke platform.</p>
        <Link href="/" className="mt-3 inline-flex min-h-11 items-center text-mark underline">Kembali ke Ruang Redaksi</Link>
        {!uploads.length ? <p className="mt-8 border-t border-rule py-5">Belum ada gambar privat. Unggah dahulu di Ruang Redaksi.</p> : <>
            <div className="mt-8 grid gap-7 border-t border-rule pt-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <section className="min-w-0">
                    <h2 className="text-2xl font-bold">Media</h2>
                    <label className="mt-4 block font-semibold" htmlFor="trial-upload">Gambar yang dipilih</label>
                    <select id="trial-upload" className="field mt-2 min-h-11 w-full" value={upload}
                        onChange={event => { setUpload(Number(event.target.value)); setResult(null) }}>
                        {uploads.map(item => <option key={item.id} value={item.id}>Gambar #{item.id} · {new Date(item.created_at).toLocaleString('id-ID')}</option>)}
                    </select>
                    <img className="mt-5 max-h-96 max-w-full border border-rule object-contain" src={'/media/' + upload + '/preview'} alt={'Pratinjau gambar #' + upload}/>
                </section>
                <section className="min-w-0">
                    <h2 className="text-2xl font-bold">Akun tujuan</h2>
                    {platforms.map(([key,label]) => <label key={key} className="mt-4 block font-semibold" htmlFor={'trial-'+key}>
                        {label}
                        <select id={'trial-'+key} className="field mt-2 min-h-11 w-full font-normal"
                            value={selected[key] ?? ''} onChange={event => { setSelected({...selected,[key]:Number(event.target.value)}); setResult(null) }}>
                            <option value="">Tidak dipilih</option>
                            {accounts.filter(account => account.platform === key).map(account => <option key={account.id} value={account.id}>
                                {account.alias || account.username || 'Akun'} · #{account.id}
                            </option>)}
                        </select>
                    </label>)}
                    <button type="button" className="action mt-6" disabled={busy || !upload || !Object.values(selected).some(Boolean)} onClick={check}>
                        {busy ? 'Memeriksa…' : 'Periksa kesiapan'}
                    </button>
                    <p role="status" className="mt-4">{message}</p>
                </section>
            </div>
            {result && <section className="mt-8 border-t border-rule pt-6" aria-label="Hasil pemeriksaan">
                <h2 className="text-2xl font-bold">Hasil pemeriksaan</h2>
                <p className="mt-2">{result.image.width} × {result.image.height} piksel · {result.image.mime}</p>
                <ul className="mt-4">{result.accounts.map(item => <li className="border-t border-rule py-3" key={item.id}>
                    <strong>{platforms.find(([key]) => key === item.platform)?.[1]} · Akun #{item.id}</strong>
                    <p>{reason[item.status] || 'Kesiapan masih perlu diperiksa di Meta.'}</p>
                </li>)}</ul>
                <p className="mt-4 text-muted">{result.message}</p>
            </section>}
        </>}
    </AppLayout>
}
