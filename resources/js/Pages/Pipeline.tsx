import { Link, router } from '@inertiajs/react'
import { useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'

type Revision = {candidate:number;copy:Copy;studio:boolean;id:number;revision_no:number;caption:string;hashtags:string[];digest:string;slides:number[];sources:{title:string;canonical_url:string}[]}
type Run = {id:number;title:string;canonical_url:string;status:string;steps:{stage:string;status:string}[];revision:Revision}
type Copy = {slides:{index:number;title:string;body:string}[];caption:string;hashtags:string[]}
function Review({rev,reviewer,returned}:{rev:Revision;reviewer:boolean;returned:boolean}) {
    const [checked,setChecked] = useState(false)
    const [busy,setBusy] = useState('')
    const [error,setError] = useState('')
    const [index,setIndex] = useState(0)
    const [draft,setDraft] = useState<Copy>(rev.copy)
    const [proposal,setProposal] = useState<Copy|null>(null)
    const dirty = JSON.stringify(draft)!==JSON.stringify(rev.copy)
    const slide = draft.slides[index]
    const editable = reviewer && rev.studio
    function change(copy:Copy){setChecked(false);setDraft(copy);setError('')}
    function send(action:string) {
        if(busy)return
        const decide = ['approved','changes_requested'].includes(action)
        if(decide && (!checked || dirty || proposal || !window.confirm(action==='approved'?'Setujui revisi tersimpan tanpa menerbitkan?':'Kembalikan ke editor?')))return
        setBusy(action);setError('')
        const data = decide ? {checked,digest:rev.digest,decision:action} : {digest:rev.digest,action,...(action==='save'?{copy:draft}:{})}
        router.post('/pipeline/'+(decide?'review':'studio')+'/'+rev.id,data,{
            preserveScroll:true,
            onSuccess:page=>{
                if(action==='generate'){
                    const result=page.props.suggestion as {id:number;copy:Copy}|null
                    if(result?.id===rev.id){setProposal(result.copy);setChecked(false)}
                    else setError('Saran tidak tersedia. Muat ulang untuk memeriksa revisi.')
                }
            },
            onError:errors=>setError(String(Object.values(errors)[0])),
            onFinish:()=>setBusy(''),
        })
    }
    return <section className="mt-5">
        <h3 className="font-bold">{rev.studio ? 'Radar #'+rev.candidate+' · ' : ''}Revisi {rev.revision_no} · Sumber</h3>
        {rev.sources.map(s=><a className="my-2 block text-mark" key={s.canonical_url} href={s.canonical_url} rel="noopener noreferrer" target="_blank">{s.title} ↗</a>)}
        <div className="my-6 grid gap-6 lg:grid-cols-[minmax(230px,340px)_1fr]">
            <div>
                <a href={'/pipeline/master/'+rev.slides[index]} target="_blank" rel="noopener noreferrer">
                    <img className="mx-auto w-full max-w-[340px] rounded-lg" src={'/pipeline/master/'+rev.slides[index]} alt={'Perbesar slide tersimpan '+(index+1)} width="1080" height="1920"/>
                </a>
                <p className="my-2 text-sm text-muted">Gambar tersimpan · klik untuk memperbesar</p>
                <div className="grid grid-cols-5 gap-2">{rev.slides.map((id,i)=>
                    <button type="button" key={id} aria-label={'Slide '+(i+1)} aria-pressed={i===index} className={'rounded border-2 '+(i===index?'border-mark':'border-rule')} onClick={()=>setIndex(i)}>
                        <img alt="" src={'/pipeline/master/'+id}/>{i+1}
                    </button>)}</div>
            </div>
            {editable?<fieldset className="min-w-0 space-y-4" disabled={!!busy}>
                <div className="flex flex-wrap items-center justify-between gap-2"><h3 className="text-xl font-bold">Slide {index+1} / 5</h3>
                    <span className="text-sm text-mark">{dirty?'Belum disimpan':'Revisi tersimpan'}</span></div>
                <label className="block">Judul<input className="field mt-1" maxLength={70} value={slide.title} onChange={e=>change({...draft,slides:draft.slides.map((s,i)=>i===index?{...s,title:e.target.value}:s)})}/></label>
                <label className="block">Isi slide<textarea className="field mt-1" rows={4} maxLength={220} value={slide.body} onChange={e=>change({...draft,slides:draft.slides.map((s,i)=>i===index?{...s,body:e.target.value}:s)})}/></label>
                <label className="block">Caption<textarea className="field mt-1" rows={5} maxLength={1200} value={draft.caption} onChange={e=>change({...draft,caption:e.target.value})}/></label>
                <p className="text-muted">{draft.hashtags.join(' ')}</p>
                <p className="text-sm text-muted">Regenerasi membuat usulan lima slide dan caption dari sumber. Saat disimpan, teks dikirim ke Groq untuk QA lalu gambar dirender ulang. Jangan masukkan data pribadi atau rahasia.</p>
                <div className="flex flex-wrap gap-2">
                    <button className="secondary" disabled={!!proposal} onClick={()=>send('generate')}>Regenerasi AI</button>
                    <button className="secondary" disabled={!dirty} onClick={()=>change(rev.copy)}>Batalkan edit</button>
                    <button className="action" disabled={!!proposal||!dirty} onClick={()=>send('save')}>Simpan revisi baru</button>
                </div>
                {proposal&&<div className="space-y-3 rounded-lg border border-mark p-4"><h4 className="font-bold">Usulan AI · belum disimpan</h4>
                    {proposal.slides.map(s=><p key={s.index}><strong>{s.index}. {s.title}</strong><br/>{s.body}</p>)}
                    <p>{proposal.caption}</p><p>{proposal.hashtags.join(' ')}</p>
                    <div className="flex flex-wrap gap-2"><button className="action" onClick={()=>{change(proposal);setProposal(null)}}>Gunakan usulan</button>
                    <button className="secondary" onClick={()=>setProposal(null)}>Abaikan</button></div></div>}
            </fieldset>:<div><p className="whitespace-pre-line">{rev.caption}</p><p>{rev.hashtags.join(' ')}</p></div>}
        </div>
        {busy&&<p role="status">Sedang memproses…</p>}
        {error&&<p role="alert" className="error">{error}</p>}
        {reviewer && !returned && <fieldset className="mt-5 border-t border-rule pt-5" disabled={!!busy||dirty||!!proposal}>
            <label className="flex items-center gap-3"><input type="checkbox" checked={checked} onChange={e=>setChecked(e.target.checked)}/>Saya telah memeriksa sumber, fakta, hak gambar, lima slide dan caption revisi tersimpan.</label>
            <div className="mt-4 flex flex-wrap gap-3">
                <button className="secondary" disabled={!checked} onClick={()=>send('changes_requested')}>Minta revisi</button>
                <button className="action" disabled={!checked} onClick={()=>send('approved')}>Setujui tanpa menerbitkan</button>
            </div>
        </fieldset>}
    </section>
}
export default function Pipeline({row,reviewer}:{row:Run;reviewer:boolean}) {
    return <AppLayout title="Editorial Studio">
        <Link className="text-mark" href="/pipeline">← Antrean Berita</Link>
        <h1 className="headline mt-5">Editorial Studio</h1>
        <p className="mt-5 text-sm font-bold text-mark">{row.status==='review_changes_requested'?'Perlu revisi':'Menunggu tinjauan manusia'} · Publikasi otomatis nonaktif</p>
        <h2 className="mt-2 text-2xl font-bold">{row.title}</h2>
        <details className="mt-3 text-sm text-muted"><summary className="cursor-pointer">Riwayat pemrosesan</summary>{row.steps.map((s,i)=><p key={i}>{s.stage} · {s.status}</p>)}</details>
        <Review key={row.revision.digest} returned={row.status==='review_changes_requested'} rev={row.revision} reviewer={reviewer}/>
    </AppLayout>
}
