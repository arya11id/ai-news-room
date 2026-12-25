import { BrandProtection, type Revision } from '../Components/BrandProtection'
import { useForm } from '@inertiajs/react'
import { useState } from 'react'
import { channels, emptyKit, Guidelines, LogoVariant, Palette, useImage, type Channel, type Kit } from '../Components/BrandKit'
import { AppLayout } from '../Layouts/AppLayout'

type Profile = {
    versions: Revision[]
    lightUrl: string | null; darkUrl: string | null; kit: Kit
    id: number; version: number; name: string; handle: string; active: boolean
    logoUrl: string | null; primary: string; accent: string; template: string; font: string
    audience: string; voice: string; accounts: number[]
}
type Account = {
    id: number; username: string | null; alias: string | null; platform: string
    previousLogin: boolean; status: string; brand: string | null
}
type Props = { brands: Profile[]; accounts: Account[] }
const blank: Profile = {
    versions: [],
    lightUrl: null, darkUrl: null, kit: emptyKit,
    id: 0, version: 0, name: '', handle: '', active: true, logoUrl: null, primary: '#162030',
    accent: '#E4FF42', template: 'headline', font: 'Anton', audience: '', voice: '', accounts: [],
}
const networks: Record<string, string> = { instagram: 'Instagram', threads: 'Threads', facebook_page: 'Facebook Pages' }
const hex = /^#[a-f0-9]{6}$/i

function ink(color: string) {
    const [r,g,b] = [1,3,5].map(i => parseInt(color.slice(i,i+2),16)/255)
        .map(n => n <= 0.04045 ? n / 12.92 : ((n + 0.055) / 1.055) ** 2.4)
    return 0.2126*r + 0.7152*g + 0.0722*b > 0.179 ? '#000' : '#fff'
}

export default function Brands({ brands, accounts }: Props) {
    const [selected, select] = useState(brands[0]?.id ?? 0)
    const profile = brands.find(b => b.id === selected) ?? blank
    return <AppLayout title="Profil Brand">
        <h1 className="headline">Profil Brand<span className="text-mark">.</span></h1>
        <Editor key={profile.id + '-' + profile.version} {...{ brands, accounts, profile, select }} />
    </AppLayout>
}

function Editor({ brands, accounts, profile, select }: Props & { profile: Profile; select: (id: number) => void }) {
    const { id, versions, logoUrl, lightUrl, darkUrl, ...values } = profile
    const form = useForm({ ...values, logo: null as File | null, removeLogo: false,
        onLight: null as File | null, onDark: null as File | null, removeLight: false, removeDark: false })
    const { data, setData, errors, processing } = form
    const [channel, choose] = useState<Channel>('instagram')
    const [fileKey, resetFile] = useState(0)
    const base = useImage(data.logo, logoUrl, data.removeLogo)
    const light = useImage(data.onLight, lightUrl, data.removeLight)
    const dark = useImage(data.onDark, darkUrl, data.removeDark)
    const primary = hex.test(data.primary) ? data.primary : blank.primary
    const accent = hex.test(data.accent) ? data.accent : blank.accent
    const src = (ink(primary) === '#000' ? light : dark) || base
    function change(next: number) {
        if (!form.isDirty || window.confirm('Buang perubahan yang belum disimpan?')) select(next)
    }
    function color(key: 'primary' | 'accent', label: string) {
        return <div className="min-w-0">
            <label htmlFor={key}>{label}</label>
            <div className="mt-2 flex gap-2">
                <input className="h-13 w-14 shrink-0 cursor-pointer" type="color" aria-label={'Pilih ' + label.toLowerCase()}
                    value={key === 'primary' ? primary : accent} onChange={e => setData(key,e.target.value.toUpperCase())} />
                <input className="field" id={key} required pattern="#[0-9A-Fa-f]{6}" maxLength={7}
                    value={data[key]} onChange={e => setData(key,e.target.value)} />
            </div>
        </div>
    }
    return <>
        <div className="my-7 flex flex-wrap items-end gap-3 border-y border-rule py-5">
            <label className="min-w-0 flex-1 basis-64">Media
                <select className="field mt-2" disabled={processing} value={id} onChange={e => change(Number(e.target.value))}>
                    <option value={0}>Profil baru</option>
                    {brands.map(b => <option key={b.id} value={b.id}>{b.name}{b.active ? '' : ' (nonaktif)'}</option>)}
                </select>
            </label>
            <button disabled={!id || processing} className="secondary" onClick={() => change(0)}>Tambah brand</button>
        </div>
        <BrandProtection id={id} versions={versions} version={profile.version} dirty={form.isDirty || processing} select={select} />
        <form className="grid items-start gap-8 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]" onSubmit={e => {
            e.preventDefault()
            form.transform(v => ({ ...v, accounts: JSON.stringify(v.accounts), kit: JSON.stringify(v.kit) }))
            form.post(id ? '/brands/' + id : '/brands', {
                forceFormData: true, preserveScroll: false,
                onError: messages => {
                    const key = (Object.keys(channels) as Channel[]).find(c => messages['kit.cta.' + c])
                    if (key) choose(key)
                },
                onSuccess: page => {
                    const saved = (page.props.brands as Profile[]).find(b => b.name === data.name.trim())
                    if (saved) select(saved.id)
                },
            })
        }}>
            <div className="min-w-0 space-y-7">
                {Object.keys(errors).length > 0 && <div role="alert" className="border-l-2 border-danger pl-4">
                    {Object.values(errors).map((msg,i) => <p key={i}>{msg}</p>)}
                </div>}
                <fieldset className="grid min-w-0 gap-4 sm:grid-cols-2" disabled={processing}>
                    <legend className="mb-4 text-2xl font-bold">Identitas media</legend>
                    <label className="min-w-0">Nama brand
                        <input required maxLength={80} className="field mt-2" value={data.name} onChange={e => setData('name',e.target.value)} />
                    </label>
                    <label className="min-w-0">Handle
                        <input maxLength={65} className="field mt-2" placeholder="@namamedia" value={data.handle} onChange={e => setData('handle',e.target.value)} />
                    </label>
                    <div className="min-w-0 sm:col-span-2">
                        <label htmlFor="logo">Logo privat</label>
                        <p id="logo-info" className="my-2 text-sm text-muted">PNG, JPG atau WebP hingga 2 MB dan 3000 piksel per sisi.</p>
                        <input key={fileKey} type="file" id="logo" aria-describedby="logo-info" className="field file:mr-3 file:font-bold"
                            accept="image/png,image/jpeg,image/webp" onChange={e => setData({ ...data, logo: e.target.files?.[0] ?? null, removeLogo: false })} />
                        {(data.logo || logoUrl) && <button type="button" className="min-h-11 underline" onClick={() => {
                            resetFile(fileKey+1)
                            setData({ ...data, logo: null, removeLogo: !data.logo && !data.removeLogo })
                        }}>{data.logo ? 'Batalkan pilihan logo' : data.removeLogo ? 'Pulihkan logo' : 'Hapus logo'}</button>}
                    </div>
                    {color('primary','Warna utama')}
                    {color('accent','Warna aksen')}
                    <label>Huruf judul<select className="field mt-2" value={data.font} onChange={e => setData('font',e.target.value)}>
                        <option>Anton</option><option>DM Sans</option></select></label>
                    <label>Tata letak<select className="field mt-2" value={data.template} onChange={e => setData('template',e.target.value)}>
                        <option value="headline">Judul besar</option><option value="brief">Ringkasan</option></select></label>
                </fieldset>
                <fieldset className="min-w-0 space-y-4 border-t border-rule pt-4" disabled={processing}>
                    <legend className="pr-4 text-2xl font-bold">Brand Kit</legend>
                    <p className="text-sm text-muted">Pratinjau memilih logo sesuai warna utama. Jika variasi kosong, logo utama akan digunakan. Batas setiap file 2 MB dan 3000 piksel per sisi.</p>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <LogoVariant light src={light} file={data.onLight} removed={data.removeLight}
                            change={(onLight,removeLight) => setData({ ...data, onLight, removeLight })} />
                        <LogoVariant light={false} src={dark} file={data.onDark} removed={data.removeDark}
                            change={(onDark,removeDark) => setData({ ...data, onDark, removeDark })} />
                    </div>
                    <Palette colors={data.kit.palette} change={palette => setData('kit',{ ...data.kit, palette })} />
                </fieldset>
                <fieldset className="min-w-0 space-y-4 border-t border-rule pt-4" disabled={processing}>
                    <legend className="pr-4 text-2xl font-bold">Karakter editorial</legend>
                    <label className="block">Pembaca utama<input className="field mt-2" maxLength={200} value={data.audience} onChange={e => setData('audience',e.target.value)} /></label>
                    <label className="block">Panduan gaya bahasa
                        <textarea rows={4} maxLength={600} className="field mt-2" placeholder="Contoh: Gunakan kalimat pendek dan jelaskan istilah teknis." value={data.voice} onChange={e => setData('voice',e.target.value)} />
                    </label>
                </fieldset>
                <fieldset className="min-w-0" disabled={processing}>
                    <Guidelines kit={data.kit} change={kit => {
                        setData('kit',kit)
                        const fields = Object.keys(errors).filter(k => k.startsWith('kit.')) as (keyof typeof errors)[]
                        if (fields.length) form.clearErrors(...fields)
                    }} channel={channel} choose={choose} />
                </fieldset>
                <fieldset className="min-w-0 border-t border-rule pt-4" disabled={processing}>
                    <legend className="pr-4 text-2xl font-bold">Akun sosial</legend>
                    <p className="mb-3 text-sm text-muted">{accounts.length ? 'Lepas akun dari brand lama sebelum menautkannya di sini. Izin publikasi tetap sama.' : 'Belum ada akun. Hubungkan akun melalui menu Akun Sosial.'}</p>
                    {accounts.map(a => {
                        const linked = profile.accounts.includes(a.id)
                        const available = !a.previousLogin && a.status.startsWith('connected_')
                        return <label key={a.id} className="flex min-h-14 items-center gap-3 border-b border-rule py-2 wrap-anywhere">
                            <input type="checkbox" className="size-11 shrink-0 accent-mark" checked={data.accounts.includes(a.id)}
                                disabled={!linked && (!!a.brand || !available)} onChange={e => setData('accounts', e.target.checked
                                    ? [...data.accounts, a.id] : data.accounts.filter(n => n !== a.id))} />
                            <span>{networks[a.platform]} · {a.username || '#' + a.id}{a.alias && ' (' + a.alias + ')'}
                                {!available && <span className="block text-sm text-muted">Koneksi tidak aktif</span>}
                                {!linked && a.brand && <span className="block text-sm text-muted">Tertaut ke {a.brand}</span>}
                            </span>
                        </label>
                    })}
                </fieldset>
                <label className="flex items-center gap-3">
                    <input type="checkbox" className="size-11 shrink-0 accent-mark" checked={data.active} disabled={processing} onChange={e => setData('active',e.target.checked)} />
                    <span>Brand aktif<span className="block text-sm text-muted">Menonaktifkan brand tetap mempertahankan tautan akun.</span></span>
                </label>
                <div className="flex flex-wrap gap-3">
                    <button className="action" disabled={processing}>{processing ? 'Menyimpan…' : id ? 'Simpan perubahan' : 'Simpan brand'}</button>
                    <button type="button" className="secondary" disabled={processing || !form.isDirty} onClick={() => {
                        form.reset(); form.clearErrors(); resetFile(fileKey+1)
                    }}>Batalkan perubahan</button>
                </div>
            </div>
            <aside className="min-w-0 lg:sticky lg:top-6">
                <h2 className="mb-4 text-xl font-bold">Pratinjau identitas</h2>
                <div className="overflow-hidden border border-rule wrap-anywhere" style={{backgroundColor:primary,color:ink(primary)}}>
                    <div className="flex flex-wrap items-center gap-3 p-5">
                        {src && <img src={src} alt="Logo brand" className="size-14 object-contain" />}
                        <strong>{data.name.trim() || 'Nama media'}</strong>
                    </div>
                    <p className={'px-5 pt-10 pb-5 font-bold leading-tight ' + (data.template === 'headline' ? 'text-4xl ' : 'text-2xl ') +
                        (data.font === 'Anton' ? 'font-display uppercase' : 'font-sans')}>Perpustakaan kota kini buka hingga malam</p>
                    {data.template === 'brief' && <p className="px-5 pb-5">Mulai Senin, warga bisa meminjam buku hingga pukul delapan malam.</p>}
                    <p className="px-5 py-3 font-bold" style={{backgroundColor:accent,color:ink(accent)}}>{data.handle ? '@' + data.handle.replace(/^@/,'') : 'Contoh judul'}</p>
                </div>
                {data.kit.cta[channel].trim() && <div className="mt-4 wrap-anywhere">
                    <h3 className="text-sm text-muted">Ajakan untuk {channels[channel]}</h3>
                    <p className="mt-1 whitespace-pre-line">{data.kit.cta[channel]}</p>
                </div>}
                <p className="mt-3 text-sm text-muted">Contoh tampilan untuk memeriksa warna dan tipografi.</p>
            </aside>
        </form>
    </>
}
