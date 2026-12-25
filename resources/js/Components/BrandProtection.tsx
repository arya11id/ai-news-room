import { useForm } from '@inertiajs/react'
import { useState } from 'react'

export type Revision = { version: number; name: string; date: string; source: number | null; changes: string[] }
type Props = { id: number; version: number; versions: Revision[]; dirty: boolean; select: (id:number) => void }
const slots = { logo:'Logo utama', onLight:'Logo latar terang', onDark:'Logo latar gelap' }
const states = { empty:'Belum diisi', ok:'Cocok', damaged:'Isi berubah', missing:'File tidak ditemukan', unverified:'Belum ada checksum' }
type Result = Record<keyof typeof slots, keyof typeof states>

export function BrandProtection({ id, version, versions, dirty, select }: Props) {
    const [checks, show] = useState<Result>()
    const [checking, wait] = useState(false)
    const [failed, fail] = useState(false)
    const [choice, choose] = useState<number>()
    const transfer = useForm({ copyName: '', config: null as File | null })
    const restore = useForm({ version })
    const locked = dirty || transfer.processing || restore.processing
    async function inspect() {
        wait(true)
        fail(false)
        show(undefined)
        try {
            const res = await fetch('/brands/' + id + '/integrity', {
                headers: { Accept:'application/json' }, cache:'no-store', signal:AbortSignal.timeout(15000),
            })
            if (!res.ok) throw Error()
            const values = await res.json()
            if (!Object.keys(slots).every(key => Object.hasOwn(states, values[key]))) throw Error()
            show(values)
        } catch {
            fail(true)
        } finally {
            wait(false)
        }
    }
    return <div className="mb-7 divide-y divide-rule border-b border-rule">
        {!!id && <details>
            <summary className="cursor-pointer py-4 font-bold">Logo dan riwayat versi · Versi {version}</summary>
            <div className="mb-6 grid items-start gap-7 md:grid-cols-[2fr_3fr]">
                <section className="min-w-0">
                    <h2 className="text-xl font-bold">Integritas logo</h2>
                    <p className="my-3 text-sm text-muted">Bandingkan file privat dengan checksum SHA-256 saat profil disimpan.</p>
                    <button type="button" className="secondary" disabled={checking} onClick={inspect}>
                        {checking ? 'Memeriksa…' : 'Periksa logo'}
                    </button>
                    <div aria-live="polite">
                        {failed && <p className="mt-3">Pemeriksaan gagal. Coba lagi atau masuk kembali.</p>}
                        {checks && <dl className="mt-4 text-sm">
                            {(Object.keys(slots) as (keyof typeof slots)[]).map(key =>
                                <div key={key} className="flex flex-wrap justify-between gap-2 border-t border-rule py-3">
                                    <dt>{slots[key]}</dt>
                                    <dd className={checks[key] === 'ok' ? 'text-mark' : 'text-paper'}>{states[checks[key]]}</dd>
                                </div>)}
                        </dl>}
                    </div>
                    <p className="mt-3 text-sm text-muted">Gunakan Cadangan di Ruang Redaksi untuk membuat ZIP terenkripsi yang mencakup logo dan riwayat.</p>
                </section>
                <section className="min-w-0">
                    <h2 className="text-xl font-bold">Riwayat Brand Kit</h2>
                    <p className="mt-2 text-sm text-muted">Jika salinan logo hilang atau rusak, pemulihan akan mencari file yang cocok dalam ZIP terenkripsi di PC ini.</p>
                    {!versions.length && <p className="mt-3 text-muted">Simpan profil untuk membuat salinan versi pertama.</p>}
                    {dirty && <p className="mt-3">Simpan atau batalkan perubahan sebelum memulihkan versi.</p>}
                    {Object.values(restore.errors).map((message,i) => <p key={i} role="alert">{message}</p>)}
                    <ol className="mt-3 max-h-96 overflow-y-auto pr-2">
                        {versions.map(v => <li key={v.version} className="border-t border-rule py-4 wrap-anywhere">
                            <p className="font-bold">Versi {v.version} · {v.name}</p>
                            <p className="text-sm text-muted">{v.date}{v.source != null && ' · Dari versi ' + v.source}</p>
                            <p className="my-2 text-sm">{v.changes.join(', ')}</p>
                            {choice !== v.version ? <button className="min-h-11 underline underline-offset-4" disabled={locked}
                                onClick={() => choose(v.version)}>Pulihkan versi {v.version}</button> :
                                <div className="border-l-2 border-mark pl-3">
                                    <p className="text-sm">Salin identitas, logo, dan panduan versi {v.version} ke versi {version+1}? Status aktif dan tautan akun tetap seperti sekarang.</p>
                                    <div className="mt-3 flex flex-wrap gap-3">
                                        <button className="action" disabled={locked} onClick={() => restore.post('/brands/' + id + '/restore/' + v.version)}>
                                            {restore.processing ? 'Memulihkan…' : 'Konfirmasi pemulihan'}
                                        </button>
                                        <button className="secondary" disabled={restore.processing} onClick={() => choose(undefined)}>Batal</button>
                                    </div>
                                </div>}
                        </li>)}
                    </ol>
                </section>
            </div>
        </details>}
        <details>
            <summary className="cursor-pointer py-4 font-bold">Impor dan ekspor konfigurasi</summary>
            <div className="mb-6 grid gap-6 md:grid-cols-2">
                <div>
                    <p className="text-muted">JSON memuat identitas, warna, tipografi, aturan, dan CTA. Logo dan tautan akun disimpan terpisah. Bagikan hanya kepada penerima yang berwenang.</p>
                    {!!id && <a className="secondary mt-4" download href={'/brands/' + id + '/export'}>Ekspor konfigurasi tersimpan</a>}
                </div>
                <form className="min-w-0 space-y-3" onSubmit={e => {
                    e.preventDefault()
                    transfer.post('/brands/import', {forceFormData:true, onSuccess: page => {
                        const rows = page.props.brands as {name:string;id:number}[]
                        const added = rows.find(b => b.name === transfer.data.copyName.trim())
                        if (added) select(added.id)
                    }})
                }}>
                    <label className="block">Nama salinan baru
                        <input className="field mt-2" required maxLength={80} value={transfer.data.copyName}
                            onChange={e => transfer.setData('copyName',e.target.value)} />
                    </label>
                    <label className="block">File JSON hingga 128 KB
                        <input className="field mt-2" type="file" accept=".json,application/json" required
                            onChange={e => transfer.setData('config',e.target.files?.[0] ?? null)} />
                    </label>
                    {Object.values(transfer.errors).map((msg,i) => <p role="alert" key={i}>{msg}</p>)}
                    {dirty && <p>Simpan atau batalkan perubahan profil sebelum mengimpor.</p>}
                    <button disabled={locked} className="action">{transfer.processing ? 'Mengimpor…' : 'Impor sebagai salinan nonaktif'}</button>
                </form>
            </div>
        </details>
    </div>
}
