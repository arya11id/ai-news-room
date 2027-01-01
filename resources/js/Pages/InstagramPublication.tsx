import { Link, router } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'

type Props = { slides:string[]; caption:string; accounts:{id:number;name:string;digest:string}[]; state:string|null }
const states:Record<string,string>={
    queued:'Konfirmasi diterima. Menunggu worker memeriksa akun dan kuota.',
    working:'Worker sedang memeriksa kiriman.',
    children:'Instagram sedang menyiapkan lima gambar.',
    carousel:'Instagram sedang menyiapkan carousel.',
    sending:'Permintaan publikasi sedang dikirim.',
    verify:'Belum ada kepastian dari Instagram. Sistem hanya memeriksa status kiriman.',
    published:'Instagram mengonfirmasi bahwa carousel sudah terbit.',
    held:'Pengiriman ditahan. Periksa akun, kuota, dan media bersama pengelola.',
    uncertain:'Status belum pasti. Periksa akun Instagram sebelum mengambil tindakan lain.',
}

export default function InstagramPublication({slides,caption,accounts,state}:Props) {
    const [current,setCurrent]=useState(0)
    const [seen,setSeen]=useState<string[]>([])
    const [broken,setBroken]=useState(false)
    const [destination,setDestination]=useState<number|null>(null)
    const [reviewed,setReviewed]=useState(false)
    const [confirmation,setConfirmation]=useState('')
    const [busy,setBusy]=useState(false)
    const [accepted,setAccepted]=useState(false)
    const [error,setError]=useState('')
    const modal=useRef<HTMLDialogElement>(null)
    const account=accounts.find(a=>a.id===destination)
    const status=state??(accepted?'queued':null)
    const canConfirm=account&&reviewed&&seen.length===5&&!broken&&!status&&!busy&&!error
    useEffect(()=>{
        if(!status||['held','uncertain','published'].includes(status))return
        const timer=window.setInterval(()=>{if(!document.hidden)router.reload({only:['state'],showProgress:false})},15000)
        return ()=>window.clearInterval(timer)
    },[status])
    function select(index:number) {
        setBroken(false)
        setCurrent(index)
    }
    async function send(){
        if(!account||!canConfirm||confirmation!=='TERBITKAN 865'||!modal.current?.open)return
        setBusy(true)
        try{
            const csrf=document.cookie.split('; ').find(v=>v.startsWith('XSRF-TOKEN='))?.slice(11)
            const response=await fetch('/publikasi/instagram/865/terbitkan',{
                method:'POST',redirect:'error',headers:{'Content-Type':'application/json',Accept:'application/json','X-XSRF-TOKEN':decodeURIComponent(csrf??'')},
                body:JSON.stringify({account:account.id,digest:account.digest,reviewed,confirmation}),
            })
            if(response.status===202)setAccepted(true)
            else setError(response.status===409?'Kiriman sudah diproses atau isi dan akun berubah. Periksa status terbaru.':
                'Konfirmasi belum diterima. Muat ulang untuk memeriksa sesi dan status kiriman.')
        }catch{
            setError('Koneksi terputus. Periksa status sebelum mencoba mengirim lagi.')
        }finally{
            modal.current?.close()
            setBusy(false)
        }
    }
    return <AppLayout title="Pratinjau Instagram">
        <Link className="text-sm text-muted" href="/pipeline?status=approved">← Antrean Berita</Link>
        <div className="mt-6 grid items-start gap-8 lg:grid-cols-[minmax(0,29rem)_minmax(0,1fr)] lg:gap-14">
            <section aria-label="Pratinjau carousel" className="mx-auto w-full min-w-0 max-w-[29rem]">
                <div className="relative aspect-[4/5] overflow-hidden rounded-lg bg-panel">
                    <img key={slides[current]} src={slides[current]} width="1080" height="1350"
                        alt={'Pratinjau slide '+(current+1)+' dari 5'} className="w-full"
                        onLoad={()=>setSeen(prev=>Array.from(new Set([...prev,slides[current]])))}
                        onError={()=>setBroken(true)}/>
                    {broken&&<p role="alert" className="absolute inset-0 bg-panel p-6 text-danger">Gambar gagal dimuat. Muat ulang halaman.</p>}
                </div>
                <div className="my-4 flex items-center justify-between gap-2">
                    <button className="secondary" disabled={!current} onClick={()=>select(current-1)} aria-label="Slide sebelumnya">←</button>
                    <p className="text-sm tabular-nums" aria-live="polite">Slide {current+1} / {slides.length}</p>
                    <button className="secondary" disabled={current===slides.length-1} onClick={()=>select(current+1)} aria-label="Slide berikutnya">→</button>
                </div>
                <div className="grid grid-cols-5 gap-2">
                    {slides.map((src,i)=><button key={src} type="button" aria-label={'Lihat slide '+(i+1)}
                        aria-pressed={i===current} onClick={()=>select(i)}
                        className="relative overflow-hidden rounded border-2 border-rule hover:border-paper aria-pressed:border-mark">
                        <img src={src} alt="" width="1080" height="1350"/>
                        <span className="absolute right-0 bottom-0 bg-ink px-1.5 text-xs text-paper">{i+1}</span>
                    </button>)}
                </div>
            </section>
            <section className="min-w-0">
                <p className="text-sm font-bold text-mark">Radar #865 · Instagram Feed</p>
                <h1 className="mt-2 font-display text-4xl uppercase sm:text-5xl">Pratinjau carousel</h1>
                <p className="mt-3 text-sm text-muted">5 slide · 1080 × 1350 px · 4:5</p>
                <h2 className="mt-7 border-t border-rule pt-5 font-bold">Caption dan tagar</h2>
                <p className="mt-3 whitespace-pre-wrap leading-relaxed">{caption}</p>
                {caption.toLowerCase().includes('belum diverifikasi secara independen')&&
                    <p className="mt-5 border-l-2 border-mark pl-3 text-sm leading-relaxed text-muted">
                        <strong className="text-paper">Catatan redaksi.</strong> Caption menyebutkan bahwa berita ini belum diverifikasi secara independen. Periksa sumber sebelum menerbitkan.
                    </p>}
                <div className="mt-6 border-t border-rule pt-5">
                    {status?<p role="status" className="font-semibold">{states[status]??'Periksa status kiriman.'}</p>
                    :!accounts.length?<p role="alert">Pengiriman belum tersedia. <Link className="text-mark underline" href="/social">Periksa koneksi Instagram</Link></p>
                    :<>
                        <fieldset><legend className="font-bold">Pilih akun tujuan</legend>
                            {accounts.map(a=><label key={a.id} className="mt-3 flex min-h-12 cursor-pointer items-center gap-3 rounded-md border border-edge px-4 hover:border-paper">
                                <input type="radio" name="account" className="size-5 shrink-0 accent-mark" checked={a.id===destination}
                                    onChange={()=>{setDestination(a.id);setReviewed(false)}}/>@{a.name}
                            </label>)}
                        </fieldset>
                        <p className="mt-5 text-sm text-muted" aria-live="polite">Sudah dilihat {seen.length} dari 5 slide. Periksa tiap slide sebelum mengirim.</p>
                        <label className="mt-3 flex cursor-pointer items-start gap-3">
                            <input type="checkbox" checked={reviewed} disabled={!account||seen.length!==5||broken}
                                onChange={e=>setReviewed(e.target.checked)} className="mt-1 size-5 shrink-0 accent-mark"/>
                            Saya sudah memeriksa lima slide, caption, hak gambar, dan akun tujuan.
                        </label>
                        <button type="button" className="action mt-6 w-full" disabled={!canConfirm}
                            onClick={()=>{setConfirmation('');modal.current?.showModal()}}>Lanjut ke konfirmasi</button>
                        <p className="mt-3 text-sm text-muted">Auto-publish nonaktif. Anda harus mengonfirmasi kiriman ini secara manual.</p>
                    </>}
                    {error&&<p className="error" role="alert">{error} <a className="underline" href="/publikasi/instagram/865">Muat ulang</a></p>}
                </div>
            </section>
        </div>
        <dialog ref={modal} aria-labelledby="send-title" onCancel={e=>{if(busy)e.preventDefault()}}
            className="m-auto w-[min(28rem,92vw)] rounded-lg border border-edge bg-panel p-5 text-paper backdrop:bg-black/80">
            <h2 id="send-title" className="text-xl font-bold">Terbitkan di Instagram?</h2>
            <p className="mt-3">Lima slide Radar #865 dan caption akan dikirim ke <strong>@{account?.name}</strong>. Kiriman bisa dilihat publik.</p>
            <label className="mt-5 block">Ketik <strong>TERBITKAN 865</strong> untuk menyetujui.
                <input className="field mt-2" autoComplete="off" disabled={busy} value={confirmation} onChange={e=>setConfirmation(e.target.value)}/>
            </label>
            <div className="mt-5 flex flex-wrap gap-3">
                <button className="secondary" disabled={busy} onClick={()=>modal.current?.close()}>Batal</button>
                <button className="action" disabled={confirmation!=='TERBITKAN 865'||!canConfirm} onClick={()=>void send()}>{busy?'Mengirim…':'Terbitkan sekarang'}</button>
            </div>
        </dialog>
    </AppLayout>
}
