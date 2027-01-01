import { Link, router } from '@inertiajs/react'
import { useEffect, useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'
import { useQueueAction } from '../Components/EditorialQueue'

type Item = {id:number;slide_count:number;score:number|null;candidate:number;title:string;category:string;status:string;stalled:boolean;started_at:string}
type Props = {tab:string;totals:Record<string,number>;items:{data:Item[];prev_page_url:string|null;next_page_url:string|null}}
const tabs:Record<string,string>={all:'Semua',selected:'Dipilih',running:'Proses AI',review:'Tinjauan',blocked:'Terhenti',approved:'Disetujui'}
const labels:Record<string,string>={selected:'Dipilih',queued:'Persiapan',ready_for_g4:'Menunggu AI',g4_processing:'Sedang diproses',
    failed:'Gagal disiapkan',needs_review:'Siap ditinjau',review_changes_requested:'Perlu revisi',review_approved:'Disetujui',g4_blocked:'Terhenti'}

export default function Queue({tab,totals,items}:Props) {
    const {change,busy,feedback}=useQueueAction(['items','totals'])
    const [counts,setCounts]=useState<Record<number,number>>({})
    useEffect(()=>{
        if(!totals.running||busy)return
        const timer=window.setInterval(()=>{if(!document.hidden)router.reload({only:['items','totals'],showProgress:false})},8000)
        return ()=>window.clearInterval(timer)
    },[totals.running,busy])
    return <AppLayout title="Antrean Berita">
        <div className="flex flex-wrap items-end justify-between gap-4">
            <h1 className="headline">Antrean Berita</h1>
            <Link className="secondary" href="/radar">+ Pilih dari Radar</Link>
        </div>
        <p className="my-5 max-w-3xl text-muted">Antrekan ke G4 untuk mengirim judul dan ringkasan pilihan ke Groq. Buka satu draf di Studio untuk menyunting dan meninjau. Publikasi otomatis nonaktif.</p>
        <nav aria-label="Status berita" className="flex flex-wrap gap-x-5 gap-y-1 border-b border-rule">
            {Object.entries(tabs).map(([key,title])=><Link key={key} href={'/pipeline?status='+key}
                aria-current={key===tab?'page':undefined}
                className="border-b-2 border-transparent py-3 text-sm font-bold text-muted aria-[current=page]:border-mark aria-[current=page]:text-mark">
                {title} <span className="ml-1 tabular-nums">{totals[key]}</span></Link>)}
        </nav>
        {feedback}
        {!items.data.length&&<p className="my-10 text-muted">Belum ada berita pada daftar ini.</p>}
        {items.data.map(item=>{
            const open=['needs_review','review_changes_requested'].includes(item.status)
            const start=['selected','failed'].includes(item.status)||item.stalled
            const cancel=start||['queued','ready_for_g4'].includes(item.status)
            const count=counts[item.id]??item.slide_count??5
            return <article key={item.id} className="grid items-center gap-3 border-b border-rule py-5 md:grid-cols-[1fr_9rem_14rem]">
                <div>
                    <p className="mb-1 text-sm text-muted">Radar #{item.candidate} · {item.score!==null&&<span className="text-mark">Nilai {item.score}/100 · </span>}{item.category} · {item.started_at.slice(0,10)}</p>
                    <h2 className="text-lg font-bold leading-snug">{item.title}</h2>
                    {!start&&<p className="mt-1 text-sm text-muted">Target awal · {item.slide_count??5} slide</p>}
                </div>
                <span className={'text-sm font-bold '+(open?'text-mark':item.status==='g4_blocked'?'text-danger':'text-muted')}>{labels[item.status]??item.status}</span>
                <div className="flex flex-wrap items-center gap-3 md:justify-end">
                    {open&&<Link className="action" href={'/pipeline/berita/'+item.id}>Buka Studio →</Link>}
                    {start&&<>
                        <label className="flex w-full items-center justify-between gap-2 text-sm font-semibold">
                            Jumlah slide
                            <select className="field min-h-11 max-w-24" aria-label={'Jumlah slide Radar #'+item.candidate}
                                value={count} disabled={busy} onChange={e=>setCounts({...counts,[item.id]:Number(e.target.value)})}>
                                {Array.from({length:20},(_,i)=><option key={i} value={i+1}>{i+1}</option>)}
                            </select>
                        </label>
                        <button disabled={busy} className="action" onClick={()=>change('editorial/'+item.id+'/queue?slide_count='+count,'Draf '+count+' slide masuk antrean.')}>{item.status==='selected'?'Antrekan ke G4':'Coba lagi'}</button>
                    </>}
                    {cancel&&<button disabled={busy} className="py-3 text-sm text-muted underline" onClick={()=>{if(window.confirm('Batalkan pilihan ini? Artikel tetap di Radar.'))void change('editorial/'+item.id,'Pilihan dibatalkan.','DELETE')}}>Batal</button>}
                    {item.status==='g4_blocked'&&<Link className="secondary" href="/radar">Kembali ke Radar</Link>}
                </div>
            </article>
        })}
        <nav className="mt-6 flex justify-between gap-4">{items.prev_page_url&&<Link href={items.prev_page_url}>← Sebelumnya</Link>}{items.next_page_url&&<Link href={items.next_page_url}>Berikutnya →</Link>}</nav>
    </AppLayout>
}
