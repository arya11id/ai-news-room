import { useState, type FormEvent } from 'react'

const modes=[
    ['semi','Semi-otomatis (disarankan)','Dahulukan topik terbaru yang mencapai skor prioritas. Jika kosong, pilih yang terbaru di atas ambang.'],
    ['auto','Otomatis penuh','Pilih satu topik dengan skor tertinggi yang lolos ambang. Jika seri, pilih yang terbaru.'],
    ['manual','Manual','Scout tetap membaca RSS. Mulai klasifikasi atau pembuatan draf sendiri dari Radar Berita.'],
] as const
const fields=[
    ['minimum','Ambang lolos analis','Lewati skor di bawah nilai ini.',0,100],
    ['priority','Skor prioritas (semi)','Hanya untuk semi-otomatis.',0,100],
    ['interval','Jeda draf (menit)','Dihitung dari jam mulai. 15 hingga 1440 menit.',15,1440],
    ['limit','Maks. draf otomatis per hari','Hitung saat masuk antrean. Draf manual bebas batas ini.',1,48],
    ['start','AI aktif mulai (jam WIB)','Gunakan jam 0 hingga 23.',0,23],
    ['end','AI berhenti (jam WIB)','Bisa melewati tengah malam. Scout tetap berjalan.',0,23],
] as const
type Numeric=typeof fields[number][0]
type Values=Record<Numeric,number>&{mode:typeof modes[number][0];enabled:boolean;poll:number}
export type Panel={settings:Values;version:number;used:number;last:number|null;running:boolean;rss:number|null}
type Draft=Omit<Values,Numeric>&Record<Numeric,string|number>
const clock=(v:string|number)=>String(v).padStart(2,'0')+'.00'

export function WorkMode({initial}:{initial:Panel}){
    const [saved,setSaved]=useState(initial)
    const [form,setForm]=useState<Draft>(initial.settings)
    const [busy,setBusy]=useState(false)
    const [problem,setProblem]=useState('')
    const [notice,setNotice]=useState('')
    const [errors,setErrors]=useState<Record<string,string>>({})
    const [stale,setStale]=useState(false)
    const ai=form.mode!=='manual'&&form.enabled
    const dirty=!saved.version||Object.entries(saved.settings).some(([k,v])=>String(v)!==String(form[k as keyof Values]))
    const status=!saved.version?'Belum diatur. RSS diperiksa tiap 15 menit dan klasifikasi tetap berjalan. Draf dibuat atas permintaan.'
        :!saved.settings.enabled?'Autopilot nonaktif.':saved.settings.mode==='manual'?'Manual. Scout tetap aktif.':
            (saved.settings.mode==='semi'?'Semi-otomatis. ':'Otomatis penuh. ')+(saved.running?'Dalam jam aktif.':'Di luar jam aktif.')
    function change(values:Partial<Draft>) {
        setForm(f=>({...f,...values}))
        setNotice('');setErrors({})
        if(!stale)setProblem('')
    }
    async function submit(e:FormEvent){
        e.preventDefault()
        if(busy||stale)return
        const values={...form}
        for(const [k] of fields){
            values[k]=values[k]===''?saved.settings[k]:Number(values[k])
        }
        if(ai&&values.start===values.end){setErrors({end:'Jam berhenti harus berbeda dari jam mulai.'});return}
        if(ai&&values.mode==='semi'&&values.priority<values.minimum){setErrors({priority:'Skor prioritas harus mencapai ambang.'});return}
        if(!ai){
            for(const [k] of fields)values[k]=saved.settings[k]
        }else if(form.mode==='auto')values.priority=saved.settings.priority
        setBusy(true);setNotice('');setProblem('');setErrors({})
        try{
            const csrf=document.cookie.split('; ').find(v=>v.startsWith('XSRF-TOKEN='))?.slice(11)
            const response=await fetch('/agents/work-mode',{method:'POST',redirect:'error',
                headers:{Accept:'application/json','Content-Type':'application/json','X-XSRF-TOKEN':decodeURIComponent(csrf??'')},
                body:JSON.stringify({...values,version:saved.version})})
            if(response.status===409){
                setStale(true);setProblem('Pengaturan berubah di sesi lain. Muat ulang sebelum menyimpan.');return
            }
            if(response.status===422){
                const result=await response.json()
                setErrors(Object.fromEntries(Object.entries(result.errors as Record<string,string[]>).map(([key,v])=>[key,v[0]])))
                setProblem('Periksa pengaturan yang ditandai.');return
            }
            if(!response.ok){setProblem('Pengaturan belum tersimpan. Periksa sesi Anda dan coba lagi.');return}
            const next:Panel=await response.json()
            setSaved(next);setForm(next.settings);setNotice('Pengaturan tersimpan untuk seluruh redaksi.')
        }catch{setProblem('Koneksi terputus. Muat ulang untuk memeriksa pengaturan terakhir.')}
        finally{setBusy(false)}
    }
    return <form onSubmit={submit} id="mode-ai" className="mt-6 scroll-mt-6 rounded-2xl border border-rule bg-[#0e1014] p-4 sm:p-6">
        <h2 className="text-xl font-bold">Mode kerja AI</h2>
        <p className="mt-2 text-sm leading-relaxed text-muted">{status} {saved.rss&&saved.version>0?'RSS tiap '+saved.rss+' menit. ':''}
            {saved.used?'Masuk antrean otomatis hari ini '+saved.used+'.':'Belum ada draf otomatis hari ini.'}
            {saved.last&&' Terakhir Radar #'+saved.last+'.'}</p>
        <fieldset disabled={busy||stale} className="mt-5 min-w-0">
            <legend className="sr-only">Pilih mode kerja AI</legend>
            <div className="grid gap-3 lg:grid-cols-3">
                {modes.map(([value,label,help])=><label key={value}
                    className={'flex cursor-pointer items-center gap-4 rounded-xl border p-4 hover:underline hover:underline-offset-4 active:translate-y-px has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-mark disabled:cursor-not-allowed '+(form.mode===value?'border-mark bg-mark/5':'border-edge')}>
                    <input className="size-5 shrink-0 accent-mark" type="radio" name="mode" value={value}
                        checked={form.mode===value} onChange={()=>change({mode:value})}/>
                    <span><strong className="block">{label}</strong><span className="mt-2 block text-sm leading-relaxed text-muted">{help}</span></span>
                </label>)}
            </div>
            {errors.mode&&<p className="error" role="alert">{errors.mode}</p>}
            <div className="mt-6 grid gap-x-5 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                {fields.map(([k,label,help,min,max])=><div key={k} className="min-w-0">
                    <label htmlFor={'ai-'+k} className="text-sm font-bold text-muted">{label}</label>
                    <input className="field mt-2 tabular-nums" id={'ai-'+k} type="number" inputMode="numeric" min={min} max={max}
                        aria-describedby={'help-'+k} aria-invalid={!!errors[k]} required disabled={!ai||k==='priority'&&form.mode!=='semi'}
                        value={form[k]} onChange={e=>change({[k]:e.target.value})}/>
                    <p id={'help-'+k} className="mt-2 text-sm text-muted">{help}</p>
                    {errors[k]&&<p className="error" role="alert">{errors[k]}</p>}
                </div>)}
                <div>
                    <label className="text-sm font-bold text-muted" htmlFor="ai-poll">Cek topik tiap (menit)</label>
                    <select className="field mt-2" id="ai-poll" value={form.poll} disabled={!form.enabled} onChange={e=>change({poll:Number(e.target.value)})}>
                        {[5,10,15,20,30,60,90,120,180,240,360,480,720,1440].map(n=><option key={n} value={n}>{n}</option>)}
                    </select>
                    <p className="mt-2 text-sm text-muted">Scout membaca RSS tanpa AI.</p>
                    {errors.poll&&<p className="error" role="alert">{errors.poll}</p>}
                </div>
            </div>
            <label className="mt-5 flex min-h-12 cursor-pointer items-center gap-3 hover:underline">
                <input type="checkbox" className="size-5 shrink-0 accent-mark" checked={form.enabled} onChange={e=>change({enabled:e.target.checked})}/>
                <span><strong>Autopilot aktif</strong>. Matikan untuk menjeda Scout dan tugas editorial otomatis. Proses yang sedang berjalan akan selesai.</span>
            </label>
        </fieldset>
        <div className="mt-5 border-t border-rule pt-4">
            <p className="text-sm leading-relaxed text-muted">{ai?
                'Pada '+clock(form.start)+' hingga '+clock(form.end)+' WIB, Hermes dapat mengirim judul dan ringkasan ke penyedia AI gratis. Setiap jadwal memilih maksimal satu topik dari 24 jam terakhir sesuai kategori dan sumber default Radar Anda saat disimpan.'
                :'Tim tetap bisa memeriksa RSS dan memilih berita secara manual.'} Semua draf wajib ditinjau. Publikasi otomatis nonaktif.</p>
            <div className="mt-4 flex flex-wrap items-center gap-4">
                <button type="submit" className="action" disabled={busy||stale}>{busy?'Menyimpan…':'Simpan mode kerja'}</button>
                {stale?<a className="secondary" href="/agents#mode-ai">Muat ulang</a>:
                    <button type="button" className="secondary" disabled={busy} onClick={()=>{setForm(saved.settings);setNotice('Pilihan dikembalikan.');setErrors({});setProblem('')}}>Batalkan perubahan</button>}
                <p className="text-sm text-muted" role="status">{notice||(!busy&&dirty?'Belum disimpan.':'')}</p>
            </div>
            {problem&&<p role="alert" className="error">{problem}</p>}
        </div>
    </form>
}
