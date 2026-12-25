import { useEffect, useState } from 'react'

export const channels = { instagram: 'Instagram', threads: 'Threads', facebook_page: 'Facebook Pages', tiktok: 'TikTok' }
export type Channel = keyof typeof channels
export type Kit = {
    palette: string[]
    rules: string
    blocked: string
    cta: Record<Channel, string>
}
export const emptyKit: Kit = {
    palette: [], rules: '', blocked: '',
    cta: { instagram: '', threads: '', facebook_page: '', tiktok: '' },
}

export function useImage(file: File | null, stored: string | null, removed: boolean) {
    const [preview, setPreview] = useState<{ file: File; url: string }>()
    useEffect(() => {
        if (!file) {
            setPreview(undefined)
            return
        }
        const url = URL.createObjectURL(file)
        setPreview({ file, url })
        return () => URL.revokeObjectURL(url)
    }, [file])
    if (file) return preview?.file === file ? preview.url : null
    return removed ? null : stored
}

type LogoProps = {
    light: boolean; src: string | null; file: File | null; removed: boolean
    change: (file: File | null, remove: boolean) => void
}

export function LogoVariant({ light, src, file, removed, change }: LogoProps) {
    const label = light ? 'latar terang' : 'latar gelap'
    return <div className="min-w-0">
        <label>
            Logo untuk {label}
            <span className={'my-2 flex h-24 items-center justify-center rounded-md border border-rule ' +
                (light ? 'bg-white text-black' : 'bg-black text-white')}>
                {src ? <img src={src} alt="" className="h-20 max-w-full object-contain" /> :
                    <span className="text-sm">{removed ? 'Akan dihapus' : 'Belum ada logo'}</span>}
            </span>
            <input type="file" className="field" aria-label={'Logo untuk ' + label} accept="image/jpeg,image/png,image/webp"
                ref={node => { if (node && !file) node.value = '' }} onChange={e => change(e.target.files?.[0] ?? null, false)} />
        </label>
        {file && <p className="mt-1 text-sm text-muted wrap-anywhere">{file.name}</p>}
        {(src || removed || file) && <button type="button" className="min-h-11 text-sm underline"
            onClick={() => change(null, !file && !removed)}>
            {file ? 'Batalkan pilihan' : removed ? 'Pulihkan' : 'Hapus'} logo {label}
        </button>}
    </div>
}

export function Palette({ colors, change }: { colors: string[]; change: (colors: string[]) => void }) {
    function update(i: number, value: string) {
        change(colors.map((color, n) => n === i ? value.toUpperCase() : color))
    }
    function append() {
        const next = ['#FFFFFF','#101820','#68737D','#C2CBD2','#435769','#EDF0F4'].find(c => !colors.includes(c))
        if (next) change([...colors, next])
    }
    return <div className="space-y-3">
        <h3 className="font-semibold">Palet tambahan ({colors.length}/6)</h3>
        {colors.map((color,i) => <div key={i} className="flex items-center gap-2">
            <input type="color" className="h-12 w-12 shrink-0 cursor-pointer" aria-label={'Pilih warna tambahan ' + (i+1)}
                value={/^#[0-9A-F]{6}$/.test(color) ? color : '#000000'} onChange={e => update(i,e.target.value)} />
            <input className="field" aria-label={'Kode warna tambahan ' + (i+1)} required pattern="#[a-fA-F0-9]{6}" maxLength={7}
                value={color} onChange={e => update(i,e.target.value)} />
            <button type="button" className="min-h-11 min-w-12 underline" aria-label={'Hapus warna ' + (i+1)}
                onClick={() => change(colors.filter((_,n) => n !== i))}>Hapus</button>
        </div>)}
        <button className="secondary" type="button" onClick={append} disabled={colors.length >= 6}>Tambah warna</button>
    </div>
}

function conflict(text: string, words: string) {
    const normalized = text.replace(/\s+/gu,' ')
    for (const line of words.split(/\r?\n/)) {
        const phrase = line.trim().replace(/\s+/gu,' ')
        if (!phrase) continue
        const literal = phrase.replace(/[.*+?^$()|[\]{}\\]/g,'\\$&')
        if (new RegExp('(?<![\\p{L}\\p{M}\\p{N}_])' + literal + '(?![\\p{L}\\p{M}\\p{N}_])','iu').test(normalized)) return phrase
    }
}

export function Guidelines({ kit, change, channel, choose }: {
    kit: Kit; change: (value: Kit) => void; channel: Channel; choose: (key: Channel) => void
}) {
    const warning = conflict(kit.cta[channel], kit.blocked)
    return <fieldset className="min-w-0 space-y-4 border-t border-rule pt-4">
        <legend className="pr-4 text-2xl font-bold">Panduan penulisan</legend>
        <label className="block">Aturan penulisan
            <textarea className="field mt-2" rows={4} maxLength={2000} value={kit.rules}
                placeholder="Contoh: Tulis sumber data dan tahun terbit saat mengutip angka."
                onChange={e => change({ ...kit, rules: e.target.value })} />
        </label>
        <label className="block">Kata dan frasa terlarang
            <textarea className="field mt-2" rows={3} maxLength={3000} value={kit.blocked} aria-describedby="blocked-help"
                onChange={e => change({ ...kit, blocked: e.target.value })} />
        </label>
        <p id="blocked-help" className="text-sm text-muted">Satu frasa per baris, hingga 100 frasa. Setiap frasa maksimal 80 karakter. Pemeriksaan berlaku pada ajakan di semua platform.</p>
        <label className="block">Platform untuk ajakan (CTA)
            <select className="field mt-2" value={channel} onChange={e => choose(e.target.value as Channel)}>
                {(Object.keys(channels) as Channel[]).map(key => <option key={key} value={key}>
                    {channels[key]}{conflict(kit.cta[key],kit.blocked) ? ' · Perlu revisi' : kit.cta[key].trim() ? ' · Terisi' : ''}
                </option>)}
            </select>
        </label>
        <label className="block">Ajakan {channels[channel]}
            <textarea rows={3} className="field mt-2" maxLength={240} value={kit.cta[channel]}
                aria-invalid={!!warning} aria-describedby="cta-hint"
                onChange={e => change({ ...kit, cta: { ...kit.cta, [channel]: e.target.value } })} />
        </label>
        <p id="cta-hint" className="text-sm text-muted" aria-live="polite">
            {warning ? 'Ganti frasa terlarang “' + warning + '”.' : kit.cta[channel].length + '/240 karakter. Menyimpan ajakan tidak menerbitkan konten.'}
        </p>
    </fieldset>
}
