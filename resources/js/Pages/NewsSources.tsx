import { useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'

type Source = { id: number; name: string; feed_url: string; language: string; is_enabled: boolean; health_status: string; feed_format: string; last_checked_at: string }
type Article = { title: string; url: string; summary: string | null; published_at: string | null; warnings: string[] }
type Preview = { test_id?: string; feed_format: string; preview: Article[]; items_seen: number; warnings: string[]; detected_mapping: Record<string, string> }
type Log = { checked_at: string; http_status: number | null; error_code: string | null; fetched_count: number; latency_ms: number }
const api = '/api/news-sources'
const empty = { name: '', url: '', language: 'id', is_enabled: false }
const messages: Record<string, string> = {
    healthy: 'Sehat', partial: 'Sebagian', fetch_failed: 'Gagal mengambil feed', mapping_error: 'Gagal membaca feed',
    unsafe_url: 'Gunakan URL publik HTTP atau HTTPS tanpa kredensial dan tanpa port khusus.',
    dns_failed: 'Domain tidak ditemukan.', invalid_xml: 'XML rusak atau mengandung deklarasi terlarang.',
    timeout: 'Waktu koneksi habis. Coba lagi.', unsupported_feed: 'Gunakan tautan RSS 2.0 atau Atom.',
    empty_feed: 'Feed kosong.', duplicate: 'Artikel duplikat dilewati.', missing_title_or_valid_link: 'Artikel tanpa judul atau URL valid dilewati.',
    item_limit: 'Hanya 500 entri pertama yang diperiksa.', rate_limited: 'Tunggu satu menit lalu coba lagi.',
    http_error: 'Server sumber menolak permintaan atau terlalu banyak pengalihan.', feed_too_large: 'Ukuran feed melebihi 2 MiB.',
}
async function request(path: string, method = 'GET', body?: object) {
    const csrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))?.slice(11)
    const r = await fetch(api + path, { method, redirect: 'error', headers: { Accept:'application/json', 'Content-Type':'application/json', 'X-XSRF-TOKEN':decodeURIComponent(csrf ?? '') }, body: JSON.stringify(body) })
    const data = await r.json()
    if (!r.ok) throw new Error(messages[data.warnings?.[0]] ?? (r.status === 429 ? messages.rate_limited : r.status === 409 ? 'URL sudah tersimpan atau data berubah. Muat ulang daftar.' : r.status === 422 ? 'Periksa isian dan uji kembali URL.' : 'Permintaan gagal. Muat ulang halaman.'))
    return data
}
export default function NewsSources({ sources, rssMinutes }: { sources: Source[]; rssMinutes:number|null }) {
    const [rows, setRows] = useState(sources)
    const [form, setForm] = useState(empty)
    const [editing, setEditing] = useState<Source | null>(null)
    const [preview, setPreview] = useState<Preview | null>(null)
    const [logs, setLogs] = useState<{id:number; items:Log[]} | null>(null)
    const [busy, setBusy] = useState(false)
    const [notice, setNotice] = useState('')
    const [error, setError] = useState('')
    const [search, setSearch] = useState('')
    const visible = rows.filter(row => (row.name+' '+row.feed_url).toLowerCase().includes(search.toLowerCase()))
    function edit(s: Source | null) {
        setEditing(s)
        setPreview(null)
        setNotice('')
        setError('')
        setForm(s ? {name:s.name, url:s.feed_url, language:s.language, is_enabled:s.is_enabled} : empty)
    }
    async function run(task: () => Promise<void>) {
        setBusy(true)
        setError('')
        setNotice('')
        try { await task() } catch (e) { setError(e instanceof Error && !(e instanceof TypeError || e instanceof SyntaxError) ? e.message : 'Koneksi gagal. Muat ulang halaman.') }
        finally { setBusy(false) }
    }
    async function reload() { setRows(await request('')); setLogs(null) }
    const canSave = !!preview?.test_id || editing?.feed_url === form.url
    return <AppLayout title="Sumber RSS">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-rule pb-6">
            <div><p className="mb-2 text-sm font-bold uppercase tracking-widest text-mark">Penemuan berita</p>
            <h1 className="text-4xl font-bold">Sumber RSS</h1></div>
            <p className="text-muted">{rows.length} sumber · {rows.filter(s => s.is_enabled).length} aktif</p>
        </div>
        <div aria-live="polite" className="py-4 text-sm text-mark">{busy ? 'Memproses…' : notice}
            {error && <p role="alert" className="text-danger">{error}</p>}</div>
        <fieldset disabled={busy} className="grid min-w-0 gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <section className="min-w-0">
                <h2 className="mb-4 text-xl font-bold">{editing ? 'Edit sumber' : 'Tambah sumber'}</h2>
                <form className="space-y-4" onSubmit={e => { e.preventDefault(); void run(async () => {
                    if (!canSave) return
                    await request(editing ? '/'+editing.id : '', editing ? 'PATCH' : 'POST', {...form,test_id:preview?.test_id})
                    edit(null); await reload(); setNotice('Sumber tersimpan.')
                }) }}>
                    <label className="block">URL feed<input className="field mt-2" type="url" required maxLength={2048} placeholder="https://contoh.id/rss.xml" value={form.url}
                        onChange={e=>{setForm({...form,url:e.target.value});setPreview(null);setNotice('');setError('')}} /></label>
                    <div className="flex items-center gap-3">
                        <button type="button" className="secondary shrink-0" disabled={!form.url} onClick={()=>run(async()=>{
                            setPreview(null)
                            const p = await request('/test','POST',{url:form.url})
                            setPreview(p); setNotice('Uji berhasil. Simpan dalam 10 menit.')
                        })}>Test Fetch</button><p className="text-sm text-muted">RSS 2.0 atau Atom publik, maks. 2 MiB. Tanpa kunci akses.</p>
                    </div>
                    <label className="block">Nama sumber<input className="field mt-2" required maxLength={191} value={form.name} onChange={e=>setForm({...form,name:e.target.value})}/></label>
                    <label className="block">Kode bahasa<input className="field mt-2" required pattern="[a-z]{2,3}(-[A-Z]{2})?" placeholder="id" value={form.language} onChange={e=>setForm({...form,language:e.target.value})}/></label>
                    <label className="flex items-center gap-2"><input type="checkbox" checked={form.is_enabled} onChange={e=>setForm({...form,is_enabled:e.target.checked})}/> Aktifkan sumber</label>
                    <p className="text-sm text-muted">{rssMinutes?'Sumber aktif diperiksa tiap '+rssMinutes+' menit.':'Pemeriksaan otomatis dijeda.'} Hasil masuk ke Radar Berita tanpa publikasi otomatis.</p>
                    <button className="action" disabled={!canSave}>Simpan sumber</button>
                    {editing && <button className="secondary ml-2" type="button" onClick={()=>edit(null)}>Batal</button>}
                </form>
            </section>
            <section className="min-w-0 rounded-lg border border-rule bg-panel p-5">
                <h2 className="text-xl font-bold">Pratinjau artikel</h2>
                {!preview ? <p className="mt-4 text-muted">Masukkan URL dan pilih Test Fetch untuk melihat hingga lima artikel.</p> : <>
                    <p className="my-3 text-sm text-mark">{preview.feed_format.toUpperCase()} · {preview.items_seen} entri ditemukan</p>
                    {preview.warnings.map(w=><p key={w} className="text-sm">{messages[w] ?? w}</p>)}
                    {preview.preview.map(a=><article key={a.url} className="border-t border-rule py-4 [overflow-wrap:anywhere]">
                        <p className="text-xs text-muted">{a.published_at ? (a.warnings.includes('date_from_updated') ? 'Diperbarui ' : '') + new Date(a.published_at).toLocaleString('id-ID') : 'Tanggal tidak tersedia'}</p>
                        <h3 className="my-1 font-bold">{a.title}</h3>
                        <p className="line-clamp-2 text-sm text-muted">{a.summary}</p>
                        <p className="mt-1 truncate text-xs text-muted">{a.url}</p>
                    </article>)}
                    <details className="text-sm"><summary className="cursor-pointer">Pemetaan otomatis</summary>
                        {Object.entries(preview.detected_mapping).map(([k,v])=><p key={k}>{k} → {v}</p>)}</details>
                </>}
            </section>
        </fieldset>
        <section className="mt-10 border-t border-rule pt-6">
            <div className="flex flex-wrap items-center justify-between gap-3"><h2 className="text-xl font-bold">Daftar sumber</h2>
            <input type="search" className="field max-w-xs" aria-label="Cari sumber" placeholder="Cari nama atau URL" value={search} onChange={e=>setSearch(e.target.value)}/></div>
            {!visible.length && <p className="py-6 text-muted">{rows.length ? 'Tidak ada hasil.' : 'Belum ada sumber tersimpan.'}</p>}
            {visible.map(s=><div key={s.id} className="border-b border-rule py-5">
                <h3 className="break-words font-bold">{s.name} · {s.language} · {s.feed_format.toUpperCase()}</h3>
                <p className="break-all text-sm text-muted">{s.feed_url}</p>
                <p className="my-2 text-sm">{s.is_enabled ? 'Aktif' : 'Nonaktif'} · {messages[s.health_status]} · {s.last_checked_at}</p>
                <fieldset disabled={busy} className="flex flex-wrap gap-2 text-sm">
                    <button className="secondary" onClick={()=>{edit(s);window.scrollTo(0,0)}}>Edit</button>
                    <button className="secondary" onClick={()=>run(async()=>{
                        const p = await request('/'+s.id+'/retest','POST')
                        edit(s);await reload();window.scrollTo(0,0)
                        if (p.preview.length) setPreview(p)
                        else setError(messages[p.warnings[0]] ?? 'Uji gagal.')
                    })}>Uji ulang</button>
                    <button className="secondary" onClick={()=>run(async()=>setLogs(logs?.id===s.id ? null : {id:s.id,items:await request('/'+s.id+'/fetch-logs')}))}>Riwayat</button>
                    <button className="secondary text-danger" onClick={()=>{if(window.confirm('Hapus sumber '+s.name+' beserta riwayat pengujiannya? Artikel tetap tersimpan di Radar.')) void run(async()=>{
                        await request('/'+s.id,'DELETE');if(editing?.id===s.id)edit(null);await reload();setNotice('Sumber dihapus.')
                    })}}>Hapus</button>
                </fieldset>
                {logs?.id===s.id && logs.items.map((l,n)=><p key={n} className="mt-2 text-sm text-muted">{l.checked_at} · HTTP {l.http_status ?? '—'} · {l.latency_ms} ms · {l.fetched_count} entri · {l.error_code ? messages[l.error_code] : 'Berhasil'}</p>)}
            </div>)}
        </section>
    </AppLayout>
}
