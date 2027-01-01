import { Link, router } from '@inertiajs/react'
import { useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'
import { WorkMode, type Panel } from '../Components/WorkMode'

type Agent = {
    code:string; task:string; locked:boolean; paused:boolean; calls:number; errors:number
    measured:number; input:number; output:number
    batch?:{time:number; titles:number; labels:string[]}
    events:{time:number; ms:number; count:number; result:string; ok:boolean; tokens:number|null}[]
    runs:{id:number; stage:string; time:number; result:string; studio:boolean}[]
}
const num = (n:number) => n.toLocaleString('id-ID')
const date = (t:number) => new Date(t*1000).toLocaleString('id-ID',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'})
const status = (a:Agent) => a.locked ? 'Terkunci' : a.paused ? 'Dijeda' : a.runs[0]?.result==='Berjalan' ? 'Berjalan'
    : a.batch?.titles===0 || a.events[0]?.ok===false || a.runs[0]?.result.startsWith('Gagal') ? 'Periksa' : 'Diizinkan'
const tokens = (a:Agent) => a.measured ? num(a.input+a.output) : '—'

export default function Agents({agents,updated,automation}:{agents:Agent[];updated:number;automation:Panel}) {
    const [code,select] = useState(agents[0].code)
    const [busy,setBusy] = useState(false)
    const a = agents.find(item=>item.code===code)!
    const radar = a.code==='radar-kategori'
    const sum = (key:'calls'|'measured'|'input'|'output'|'errors') => agents.reduce((n,x)=>n+x[key],0)
    const paused = agents.filter(x=>x.paused && x.code!=='radar-kategori')
    function change() {
        if (!a.paused && !confirm(radar?'Jeda klasifikasi judul baru?':'Jeda antrean baru G4 untuk semua editor? Pekerjaan yang sudah berjalan akan selesai.')) return
        setBusy(true)
        router.post('/agents/'+a.code,{paused:!a.paused},{preserveScroll:true,onFinish:()=>setBusy(false)})
    }
    return <AppLayout title="Agen Hermes">
        <header className="flex flex-wrap items-center justify-between gap-3">
            <div><p className="text-sm text-mark">9Router · Groq, Gemini, OpenRouter Free</p>
                <h1 className="text-3xl font-bold">Agen Hermes</h1></div>
            <a className="secondary" href="#mode-ai">Mode kerja AI</a>
            <button className="secondary" onClick={()=>router.reload({only:['agents','updated']})}>Perbarui · {date(updated)}</button>
        </header>
        <div className="my-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            {[['Panggilan',num(sum('calls'))],['Token masuk',sum('measured')?num(sum('input')):'—'],['Token keluar',sum('measured')?num(sum('output')):'—'],['Galat inferensi',num(sum('errors'))]].map(([label,value])=>
                <div key={label} className="rounded-lg border border-edge bg-panel p-4"><p className="text-sm text-muted">{label}</p><strong className="text-2xl tabular-nums">{value}</strong></div>)}
        </div>
        <p className="mb-4 text-sm text-muted">7 hari kalender UTC · Token terukur pada {sum('measured')} dari {sum('calls')} panggilan sejak pencatatan aktif, termasuk uji dan Studio.</p>
        {paused.length>0 && <p className="mb-4 text-mark">Antrean baru G4 dijeda oleh {paused.map(x=>x.code).join(', ')}.</p>}
        <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            <div className="overflow-hidden rounded-lg border border-edge">
                <div className="flex justify-between bg-panel px-4 py-3 text-sm text-muted"><span>Peran dan status</span><span>Token · Galat</span></div>
                {agents.map(item=><button key={item.code} aria-pressed={item.code===code} onClick={()=>select(item.code)}
                    className="flex w-full items-center justify-between gap-2 border-t border-edge px-4 py-3 text-left hover:bg-panel aria-pressed:bg-mark/10 aria-pressed:text-mark">
                    <span><b>{item.code}</b><small className="block text-muted">{status(item)}</small></span>
                    <span className="tabular-nums">{tokens(item)} · {item.errors}</span>
                </button>)}
            </div>
            <section className="rounded-lg border border-edge bg-panel p-5" aria-live="polite">
                <div className="flex flex-wrap items-center justify-between gap-2"><h2 className="text-xl font-bold">{a.code}</h2>
                    {!a.locked && <button disabled={busy} className="secondary" onClick={change}>{a.paused?'Lanjutkan':radar?'Jeda klasifikasi':'Jeda agen'}</button>}
                </div>
                <p className="my-2">{a.task}</p>
                <p className="text-sm text-muted">{a.locked?'Belum diaktifkan.':radar?'Jeda berlaku untuk batch RSS berikutnya.':'Jeda menahan antrean baru G4. Pekerjaan berjalan dan revisi manual Studio tetap tersedia.'}</p>
                <p className="mt-4 text-sm text-mark">{a.calls} panggilan · {a.measured?num(a.input)+' masuk · '+num(a.output)+' keluar':'Token belum terukur'}</p>
                {radar && <div className="mt-4 border-t border-edge pt-3">
                    <h3 className="font-semibold">Hasil klasifikasi RSS terakhir</h3>
                    {a.batch ? <p className="text-sm">{date(a.batch.time)} · {a.batch.titles ? a.batch.titles+' judul · '+a.batch.labels.join(' · ') : 'Gagal memproses atau memvalidasi batch'}</p> : <p className="text-muted">Menunggu batch RSS baru.</p>}
                </div>}
                {!radar && !a.locked && <><h3 className="my-3 font-semibold">Hasil tahap G4 terakhir</h3>
                    {!a.runs.length && <p className="text-muted">Belum ada tugas.</p>}
                    {a.runs.map((r,i)=><div key={i} className="flex flex-wrap justify-between gap-2 border-t border-edge py-2 text-sm">
                        <span>{r.studio?<Link className="text-mark underline" href={'/pipeline/berita/'+r.id}>Studio #{r.id}</Link>:'#'+r.id} · {r.stage} · {date(r.time)}</span><b>{r.result}</b>
                    </div>)}</>}
                <h3 className="my-3 font-semibold">Respons model terakhir</h3>
                {!a.events.length && <p className="text-muted">Belum ada panggilan tercatat.</p>}
                {a.events.map((e,i)=><div key={i} className="flex flex-wrap justify-between gap-1 border-t border-edge py-2 text-sm">
                    <span>{date(e.time)} · {radar && e.count+' judul · '}{num(e.ms)} ms</span>
                    <span className={e.ok?'':'text-danger'}>{e.result} · {e.tokens===null?'—':num(e.tokens)} token</span>
                </div>)}
            </section>
        </div>
        <WorkMode initial={automation}/>
    </AppLayout>
}
