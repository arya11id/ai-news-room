import { Link, router } from '@inertiajs/react'
import { useEffect, useState } from 'react'
import { useEditorial, type Selection } from '../Components/EditorialQueue'
import { AppLayout } from '../Layouts/AppLayout'

type Story = {id:number;category:string; topic_cluster_id:number; title:string; excerpt:string|null; published_at:string|null; created_at:string; updated:boolean; links:{name:string;url:string}[]}
type Article = Story & {
    related:Story[]; score:number; count:number; sources:number; hits:number; published:string|null
    parts:{focus:number|null; freshness:number; coverage:number; followup:number}
}
type Run = {status:string; started_at:string; finished_at:string|null; sources_checked:number; sources_total:number; sources_failed:number; duplicates:number; candidates_found:number}
type Options = {source?:number|string|null;age?:string|null;minimum?:string|number;sort?:string}
function optionsFor(values:Options) {
    return {source:String(values.source??'all'),age:values.age??'all',minimum:String(values.minimum??0),sort:values.sort??'priority'}
}
type Props = {
    rssMinutes:number|null
    defaultFilters:Options;defaultCategories:string[];categories:Record<string,string>;categoryCounts:Record<string,number>
    editorial:Selection[]; canSelect:boolean
    terms:string[]; articleCount:number; articles:Article[]; total:number; current:number; last:number; canRun:boolean; run:Run|null
    filters:Options & {categories:string[];q?:string;multiple?:string;view?:string;focus?:string}
    sources:{id:number;name:string;is_enabled:boolean}[]
}
const labels:Record<string,string> = {paused:'Pemeriksaan dijeda',running:'Sedang memeriksa', completed:'Selesai', partial:'Sebagian gagal', failed:'Gagal', timeout:'Waktu habis'}
function stamp(value:string) {
    return new Intl.DateTimeFormat('id-ID',{timeZone:'Asia/Jakarta', day:'numeric', month:'short', year:'numeric', hour:'2-digit',minute:'2-digit'}).format(new Date(value.replace(' ','T')+'Z'))+' WIB'
}

function Evidence({story}:{story:Story}) {
    return <div className="mt-2 flex flex-wrap gap-x-5 gap-y-2 text-sm font-bold text-mark">
        {story.links.map(l=><a key={l.url+l.name} target="_blank" rel="noopener noreferrer nofollow" href={l.url}>{l.name} ↗</a>)}
    </div>
}

function Ranking({a,terms}:{a:Article;terms:string[]}) {
    const scale=terms.length ? 1 : 2
    return <details className="mt-3 text-sm">
        <summary className="cursor-pointer py-2 text-paper">Rincian nilai</summary>
        <dl className="space-y-1 border-l border-edge pl-3">
            {terms.length>0 && <><dt>Fokus · {a.parts.focus}/50</dt><dd>{a.hits} dari {terms.length} kata dalam satu judul</dd></>}
            <dt>Kebaruan · {a.parts.freshness}/{25*scale}</dt>
            <dd>{a.published ? stamp(a.published) : 'Tanpa tanggal'}</dd>
            <dt>Sumber · {a.parts.coverage}/{15*scale}</dt>
            <dt>Liputan lanjutan · {a.parts.followup}/{10*scale}</dt>
        </dl>
    </details>
}

export default function Radar({rssMinutes,defaultFilters,defaultCategories,categories,categoryCounts,editorial,canSelect,terms,articleCount,articles, total, current, last, filters, sources, run, canRun}:Props) {
    const [assessing,setAssessing]=useState(false)
    const [assessment,setAssessment]=useState('')
    async function classify(){
        setAssessing(true);setAssessment('')
        try {
            const csrf=document.cookie.split('; ').find(item=>item.startsWith('XSRF-TOKEN='))?.slice(11)
            const response=await fetch('/agents/classify',{method:'POST',redirect:'error',headers:{Accept:'application/json','X-XSRF-TOKEN':decodeURIComponent(csrf??'')}})
            setAssessment(response.ok?'Permintaan klasifikasi masuk antrean. Periksa hasil di Agen Hermes.':
                response.status===409?'Klasifikasi dijeda. Periksa Agen Hermes.':'Permintaan gagal. Periksa sesi dan coba lagi nanti.')
        } catch {setAssessment('Koneksi terputus. Periksa antrean sebelum mencoba lagi.')}
        finally {setAssessing(false)}
    }
    const [chosen,setChosen] = useState(filters.categories)
    const [fields,setFields]=useState(()=>optionsFor(filters))
    function control(key:keyof Options){
        return {value:fields[key],onChange:(event:React.ChangeEvent<HTMLInputElement|HTMLSelectElement>)=>setFields({...fields,[key]:event.target.value})}
    }
    const matches=(values:Options)=>JSON.stringify({...fields,minimum:fields.minimum||'0'})===JSON.stringify(optionsFor(values))
    const [saving,setSaving] = useState(false)
    const [categoryError,setCategoryError] = useState('')
    const keys=Object.keys(categories)
    const selected=keys.filter(k=>chosen.includes(k))
    const same=(values:string[])=>values.length===selected.length && values.every(k=>selected.includes(k))
    const [busy,setBusy] = useState(false)
    const [error,setError] = useState('')
    const selection = useEditorial(editorial,canSelect)
    const topics = filters.view !== 'articles'
    const running = run?.status === 'running'
    const active = sources.filter(s=>s.is_enabled).length
    useEffect(()=>{
        const timer = window.setInterval(()=>{
            if (!document.hidden && !busy && !saving && !selection.busy) router.reload({only:['rssMinutes','categoryCounts','editorial','canSelect','run','sources','articles','last','total','current','articleCount','terms'],showProgress:false})
        }, running ? 4000 : 60000)
        return ()=>window.clearInterval(timer)
    },[running,busy,saving,selection.busy])
    async function start() {
        setBusy(true)
        setError('')
        try {
            const csrf = document.cookie.split('; ').find(item=>item.startsWith('XSRF-TOKEN='))?.slice(11)
            const response = await fetch('/api/discovery/runs',{method:'POST',redirect:'error',headers:{Accept:'application/json','X-XSRF-TOKEN':decodeURIComponent(csrf ?? '')}})
            if (!response.ok) {
                setError(response.status===429 ? 'Tunggu satu menit sebelum memeriksa lagi.' : 'Pemeriksaan gagal dimulai. Muat ulang halaman.')
                return
            }
            router.reload()
        } catch { setError('Tidak dapat menghubungi server.') }
        finally { setBusy(false) }
    }
    const page = (n:number)=>router.get('/radar',{...filters,...optionsFor(filters),page:n})
    return <AppLayout title="Radar Berita">
        <header className="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p className="mb-2 text-sm font-bold uppercase tracking-widest text-mark">RSS dan Atom · {rssMinutes?'tiap '+rssMinutes+' menit':'otomatis dijeda'}</p>
                <h1 className="headline">Radar Berita</h1>
            </div>
            {canRun && <div className="flex flex-wrap gap-2">
                <Link href="/news-sources" className="secondary">Kelola sumber</Link>
                <button type="button" className="secondary" disabled={assessing} onClick={()=>void classify()}>{assessing?'Mengantrekan…':'Nilai kategori sekarang'}</button>
                <button type="button" className="action" disabled={!active || busy || running} onClick={start}>{busy || running ? 'Memeriksa…' : 'Periksa sekarang'}</button>
            </div>}
        </header>
        {canRun&&<p className="mt-2 text-sm text-muted" role="status">{assessment||'Penilaian kategori mengirim hingga 24 judul baru ke penyedia AI gratis.'}</p>}
        {error && <p role="alert" className="error">{error}</p>}
        <section aria-label="Pemeriksaan terakhir" aria-live="polite" className="my-7 grid gap-5 rounded-lg border border-rule bg-panel p-5 md:grid-cols-[2fr_3fr]">
            <div>
                <h2 className={run?.sources_failed || run?.status==='timeout' ? 'text-danger' : 'text-mark'}>{run ? labels[run.status] : 'Belum ada pemeriksaan'}</h2>
                <p className="mt-1 text-sm text-muted">{run ? stamp(run.finished_at ?? run.started_at) : active+' sumber aktif'}</p>
                {!!run?.sources_failed && <p className="text-sm">{run.sources_failed} sumber gagal atau dilewati</p>}
            </div>
            <dl className="grid grid-cols-3 gap-3">
                {[['Sumber diperiksa',run ? run.sources_checked+'/'+run.sources_total : '—'],['Artikel baru',run?.candidates_found ?? '—'],['Duplikat',run?.duplicates ?? '—']].map(([label,value])=>
                    <div key={label} className="flex flex-col-reverse justify-end border-l border-rule pl-3">
                        <dt className="text-sm text-muted">{label}</dt><dd className="text-2xl font-semibold tabular-nums">{value}</dd>
                    </div>)}
            </dl>
        </section>
        {selection.panel}
        <form key={JSON.stringify(filters)} className="grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr]" onSubmit={e=>{
            e.preventDefault()
            if(!selected.length || saving)return
            const params:Record<string,string|string[]>={categories:selected,minimum:'0'}
            new FormData(e.currentTarget).forEach((value,key)=>{if(value)params[key]=String(value)})
            const save=(e.nativeEvent as SubmitEvent).submitter?.id==='save-radar'
            setCategoryError('')
            setSaving(true)
            const options={
                preserveScroll:true,
                onError:(errors:Record<string,string>)=>setCategoryError(Object.values(errors)[0]??'Periksa pilihan kategori.'),
                onFinish:()=>setSaving(false),
            }
            if(save)router.post('/radar/preferences',params,options)
            else router.get('/radar',params,options)
        }}>
            <fieldset className="col-span-full min-w-0 rounded-lg border border-rule bg-panel p-4 sm:p-5" disabled={saving}>
                <legend className="sr-only">Kategori AI</legend>
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div><h2 className="text-lg font-bold">Kategori AI <span className="ml-2 text-sm text-mark">{selected.length} / {keys.length}</span></h2>
                    <p className="text-sm text-muted">Pilih satu atau beberapa kategori. Agen radar-kategori mengklasifikasikan judul RSS lewat Groq, Gemini, atau OpenRouter Free.</p></div>
                    <div className="flex flex-wrap gap-4 text-sm font-bold text-mark">
                        <button type="button" onClick={()=>setChosen(keys)}>Semua</button>
                        <button type="button" onClick={()=>setChosen(keys.filter(k=>!['politik','pending'].includes(k)))}>Tanpa politik</button>
                        <button type="button" onClick={()=>setChosen([])}>Kosongkan</button>
                    </div>
                </div>
                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    {keys.map(k=>{
                        const on=selected.includes(k)
                        return <label key={k} className={'flex min-h-11 cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm '+(on?'border-mark/50 bg-mark/5 text-paper':'border-rule text-muted')}>
                            <input type="checkbox" className="size-4 shrink-0 accent-mark" checked={on}
                                onChange={()=>setChosen(on?selected.filter(x=>x!==k):[...selected,k])}/>
                            {categories[k]} <span className="ml-auto tabular-nums text-muted">{categoryCounts[k]??0}</span>
                        </label>
                    })}
                </div>
            </fieldset>
            <label className="text-sm text-muted sm:col-span-2">Fokus redaksi
                <input className="field mt-2" name="focus" maxLength={100} defaultValue={filters.focus ?? ''} placeholder="Misalnya banjir Jakarta atau harga beras"/>
            </label>
            <label className="text-sm text-muted">Urutan
                <select className="field mt-2" name="sort" {...control('sort')}>
                    <option value="priority">Prioritas tertinggi</option><option value="latest">Terbaru</option><option value="coverage">Cakupan sumber</option>
                </select>
            </label>
            <label className="text-sm text-muted">Tampilan
                <select className="field mt-2" name="view" defaultValue={filters.view ?? 'topics'}>
                    <option value="topics">Per topik</option><option value="articles">Per artikel</option>
                </select>
            </label>
            <label className="text-sm text-muted">Cari judul
                <input className="field mt-2" type="search" name="q" maxLength={100} defaultValue={filters.q ?? ''} placeholder="Cari judul berita"/>
            </label>
            <label className="text-sm text-muted">Sumber berita
                <select className="field mt-2" name="source" {...control('source')}>
                    <option value="all">Semua sumber</option>
                    {sources.map(s=><option key={s.id} value={s.id}>{s.name}{s.is_enabled?'':' (nonaktif)'}</option>)}
                </select>
            </label>
            <label className="text-sm text-muted">Rentang waktu
                <select className="field mt-2" name="age" {...control('age')}>
                    <option value="all">Semua waktu</option><option value="24">24 jam terakhir</option>
                    <option value="72">3 hari terakhir</option><option value="168">7 hari terakhir</option><option value="unknown">Tanpa tanggal</option>
                </select>
            </label>
            <label className="text-sm text-muted">Nilai minimum
                <input className="field mt-2" type="number" min={0} max={100} name="minimum" placeholder="0–100" {...control('minimum')}/>
            </label>
            <label className="col-span-full flex min-h-10 items-center gap-2 text-sm"><input name="multiple" type="checkbox" value="1" defaultChecked={filters.multiple==='1'}/>Dari beberapa sumber</label>
            <div className="col-span-full border-t border-rule pt-4">
                <div className="flex flex-wrap items-center gap-3">
                    <button type="submit" className="action" disabled={saving||!selected.length}>Terapkan filter</button>
                    <button type="submit" id="save-radar" className="secondary" disabled={saving||!selected.length}>Simpan sebagai default</button>
                    <button type="button" disabled={saving} className="min-h-11 text-sm text-mark" onClick={()=>{setChosen(defaultCategories);setFields(optionsFor(defaultFilters));setCategoryError('')}}>Gunakan default</button>
                    <Link className="secondary" href="/radar">Reset ke default</Link>
                </div>
                <p className="mt-2 text-sm text-muted" role="status">{saving?'Memproses…':!selected.length?'Pilih minimal satu kategori.':!same(filters.categories)||!matches(filters)?'Pilihan belum diterapkan.':same(defaultCategories)&&matches(defaultFilters)?'Filter default akun sedang digunakan.':'Filter sementara aktif.'} Default menyimpan kategori, sumber, rentang waktu, nilai minimum dan urutan.</p>
                {categoryError&&<p role="alert" className="error">{categoryError}</p>}
            </div>
        </form>
        <div className="mt-4 text-sm text-muted">
            <p>{terms.length ? 'Kata fokus aktif · '+terms.join(' · ') : 'Isi fokus redaksi untuk mengutamakan judul yang sesuai.'}</p>
            <details className="mt-1 max-w-3xl">
                <summary className="cursor-pointer py-2 text-paper">Cara membaca prioritas</summary>
                <p>Radar mengelompokkan judul yang berbagi kata penting dalam 48 jam dari berita acuan. Periksa apakah setiap artikel membahas peristiwa yang sama.</p>
                <p className="mt-2">Dengan fokus, kecocokan hingga delapan kata unik pertama pada satu judul menyumbang 50 poin. Radar memakai judul paling cocok sebagai wakil topik. Kolom pencarian menyaring hasil secara terpisah.</p>
                <p className="mt-2">Tanggal terbaru, jumlah sumber hingga tiga, dan liputan lanjutan hingga dua artikel menyumbang 25, 15, dan 10 poin. Tanpa fokus, bobot ketiganya digandakan. Nilai dihitung dari artikel yang lolos filter.</p>
                <p className="mt-2">Nilai membantu menentukan urutan tinjauan. Redaksi tetap perlu memeriksa fakta dan independensi sumber.</p>
            </details>
        </div>
        <div className="mt-6 flex flex-wrap justify-between gap-2 border-b border-rule pb-3">
            <h2 className="font-bold">{topics ? total+' topik · ' : ''}{articleCount} artikel unik</h2><span className="text-sm text-muted">Belum ditinjau redaksi</span>
        </div>
        {!articles.length && <p className="py-12 text-muted">{!active && !total ? 'Belum ada artikel. Aktifkan sumber RSS untuk mulai.' : 'Tidak ada artikel di halaman ini. Periksa filter atau status sumber.'}</p>}
        {articles.map((a,i)=><article key={a.id} className="grid min-w-0 gap-3 border-b border-rule py-6 md:grid-cols-[12rem_1fr] md:gap-8">
            <div className="text-sm text-muted">
                <div className="mb-3 flex items-baseline gap-3 tabular-nums">
                    <span>#{(current-1)*20+i+1}</span>
                    <span className="text-3xl font-bold text-mark">{a.score}<small className="text-sm font-normal text-muted"> / 100</small></span>
                </div>
                <p className="mb-1 font-semibold text-paper">{a.published_at ? (a.updated ? 'Diperbarui' : 'Terbit') : 'Tanggal tidak tersedia'}</p>
                <p>{a.published_at ? stamp(a.published_at) : 'Ditemukan '+stamp(a.created_at)}</p>
                <Ranking a={a} terms={terms}/>
            </div>
            <div className="min-w-0 [overflow-wrap:anywhere]">
                <p className="mb-2 text-sm text-muted"><strong className="text-mark">{a.category}</strong> · {a.count} artikel · {a.sources} sumber terdaftar{a.sources < 2 ? ' · Perlu pembanding' : ''}</p>
                <h3 className="text-xl font-bold leading-snug sm:text-2xl">{a.title}</h3>
                {a.excerpt && <p className="mt-2 line-clamp-3 text-muted">{a.excerpt}</p>}
                <Evidence story={a}/>
                {selection.button(a,a.score)}
                {!!a.related.length && <details className="mt-3 border-t border-rule">
                    <summary className="cursor-pointer py-3 font-bold">{a.related.length} artikel terkait</summary>
                    {a.related.map(story=><div className="mb-4 border-l border-edge pl-4" key={story.id}>
                        <p className="text-sm text-muted">{story.category} · {story.published_at ? stamp(story.published_at) : 'Tanpa tanggal'}</p>
                        <h4 className="font-semibold">{story.title}</h4>
                        <Evidence story={story}/>
                        {selection.button(story,a.score)}
                    </div>)}
                </details>}
            </div>
        </article>)}
        {last>1 && <nav aria-label="Halaman berita" className="mt-6 flex flex-wrap items-center justify-between gap-3">
            <button className="secondary" disabled={current<=1} onClick={()=>page(current-1)}>Sebelumnya</button>
            <span>{current} / {last}</span>
            <button className="secondary" disabled={current>=last} onClick={()=>page(current+1)}>Berikutnya</button>
        </nav>}
    </AppLayout>
}
