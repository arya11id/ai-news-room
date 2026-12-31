import { useState } from 'react'
import { Link, router } from '@inertiajs/react'

const states = {
    selected: 'Dipilih',
    g4_processing:'Sedang diproses',
    needs_review:'Siap ditinjau',
    review_approved:'Disetujui',
    review_changes_requested:'Perlu revisi',
    queued: 'Sedang disiapkan',
    ready_for_g4: 'Menunggu giliran AI',
    failed: 'Persiapan gagal',
}
export type Selection = {
    id:number; lead_id:number; topic_id:number; title:string; url:string; articles:number
    status:keyof typeof states; stalled:boolean
}

export function useQueueAction(only:string[]) {
    const [busy,setBusy] = useState(false)
    const [message,setMessage] = useState('')
    const [problem,setProblem] = useState('')
    async function change(path:string, success:string, method='POST') {
        if (busy) return
        setBusy(true)
        setMessage('')
        setProblem('')
        try {
            const csrf = document.cookie.split('; ').find(item=>item.startsWith('XSRF-TOKEN='))?.slice(11)
            const response = await fetch('/api/'+path, {method,redirect:'error',headers:{
                Accept:'application/json','X-XSRF-TOKEN':decodeURIComponent(csrf ?? ''),
            }})
            if (response.ok) {
                setMessage(success)
            } else {
                setProblem(response.status===409 ? 'Pilihan sudah berubah. Periksa daftar terbaru.' :
                    response.status===429 ? 'Tunggu satu menit sebelum mencoba lagi.' :
                    response.status===419 ? 'Sesi berakhir. Muat ulang halaman.' : 'Tindakan gagal. Periksa status kandidat.')
            }
            router.reload({only,onFinish:()=>setBusy(false)})
        } catch {
            setProblem('Koneksi terputus. Muat ulang untuk memeriksa status.')
            setBusy(false)
        }
    }

    const feedback=<div aria-live="polite">
        {message&&<p className="my-3 text-mark">{message} <Link className="underline" href="/pipeline">Lihat antrean →</Link></p>}
        {problem&&<p className="error" role="alert">{problem}</p>}
    </div>
    return {busy,change,feedback}
}

export function useEditorial(items:Selection[],allowed:boolean){
    const {busy,change,feedback}=useQueueAction(['editorial','canSelect'])
    function button(story:{id:number},score:number){
        if(!allowed)return null
        const choice=items.find(s=>s.lead_id===story.id)
        if(choice)return <Link className="secondary mt-3" href="/pipeline">{states[choice.status]} · Lihat antrean →</Link>
        return <button className="secondary mt-3" disabled={busy} onClick={()=>change('radar/'+story.id+'/select?score='+score,'Berita ditambahkan ke antrean.')}>Pilih berita</button>
    }
    const panel=allowed?<div className="mb-4 flex flex-wrap items-center justify-between gap-2">
        <Link className="font-bold text-mark" href="/pipeline">Antrean Berita →</Link>{feedback}
    </div>:null
    return {panel,button,busy}
}
