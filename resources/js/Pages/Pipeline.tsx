import { Link, router } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import { AppLayout } from '../Layouts/AppLayout'
import '../../css/studio.css'

type Crop = {x:number; y:number; zoom:number}
type RssChoice = {index:number;hash:string}
type Photo = {src:string;file?:File;position:Crop;rss?:RssChoice;savedRss?:number}
type Style = {template:'blue'|'black'|'full';highlight:string|null}
function marked(text:string,terms:string[]){
    const lower=text.toLowerCase()
    return text.split(/(\s+)/).map((word,i,all)=>{
        const offset=all.slice(0,i).join('').length
        return word.trim() && terms.some(t=>{
            const start=lower.lastIndexOf(t,offset+word.length-1)
            return start>=0 && start+t.length>offset
        })?<mark key={i}>{word}</mark>:word
    })
}
type Copy = {slides:{index:number;title:string;body:string}[];caption:string;hashtags:string[]}
type Claim = {text:string;location:string;examined?:string[];conflicts?:string[];evidence:{publisher:string;url:string}[]}
function ClaimList({claims,dirty}:{claims:Claim[];dirty:boolean}){
    const verified=claims.filter(c=>c.evidence.length>0)
    const pending=claims.filter(c=>!c.evidence.length)
    return <section className="sheet claim-list" aria-label="Pemeriksaan klaim">
        <h2>Pemeriksaan klaim</h2>
        <p className="dim">{dirty?'Menampilkan revisi tersimpan. Simpan perubahan untuk memperbarui daftar.':'Status berlaku untuk kalimat yang tercantum. Periksa kembali judul dan rincian lain sebelum menyetujui.'}</p>
        {[pending,verified].map((group,index)=><details key={index} open={group.length>0}>
            <summary>{index?'Terverifikasi lintas sumber':'Belum terverifikasi'} ({group.length})</summary>
            {group.map(c=><article key={c.location+c.text}>
                <small>{c.location}</small>
                <p>{c.text}</p>
                {!!c.conflicts?.length && <small>Keterangan berbeda dari {c.conflicts.join(', ')}. Periksa sebelum menyetujui.</small>}
                {!c.evidence.length && !!c.examined?.length && <small>Sudah diperiksa · {c.examined.join(', ')}</small>}
                {c.evidence.map(e=><a key={e.url} className="source" href={e.url} target="_blank" rel="noopener noreferrer">{e.publisher} ↗</a>)}
            </article>)}
            {!group.length&&<p className="dim">Belum ada klaim dalam kelompok ini.</p>}
        </details>)}
    </section>
}
type Revision = {candidate:number;copy:Copy;studio:boolean;id:number;revision_no:number;digest:string;slides:number[]
    claims?:Claim[]
    headlineOptions?:Record<number,string[]>
    canUpload:boolean;photos:Record<number,Crop>
    rssOptions?:number[];rssSlides?:Record<number,number>
    styles?:Record<number,Style>
    coverIndex?:number
    sources:{title:string;canonical_url:string}[];hasCover:boolean;crop:Crop|null}
type Run = {id:number;title:string;status:string;steps:{stage:string;status:string}[];revision:Revision}
const center:Crop = {x:500,y:500,zoom:100}
function RssOption({revision,index,slide,selected,locked,onUse}:{
    revision:number;index:number;slide:number;selected:boolean;locked:boolean;onUse:(photo:Photo)=>void
}){
    const [photo,setPhoto]=useState<Photo|null>(null)
    const [failed,setFailed]=useState(false)
    const [attempt,setAttempt]=useState(0)
    useEffect(()=>{
        const controller=new AbortController()
        let src=''
        async function load(){
            const response=await fetch('/pipeline/rss-photo/'+revision+'/'+index,{
                signal:controller.signal,redirect:'error',headers:{Accept:'image/jpeg'}
            })
            const hash=response.headers.get('X-Photo-Hash')
            if(!response.ok||!hash||!/^[a-f0-9]{64}$/.test(hash))throw Error()
            const blob=await response.blob()
            if(blob.type!=='image/jpeg')throw Error()
            if(controller.signal.aborted)return
            src=URL.createObjectURL(blob)
            setPhoto({src,rss:{index,hash},position:center})
        }
        load().catch(()=>{if(!controller.signal.aborted)setFailed(true)})
        return ()=>{controller.abort();if(src)URL.revokeObjectURL(src)}
    },[revision,index,attempt])
    if(failed)return <div className="rss-status">
        <span role="status">Foto RSS {index+1} tidak tersedia.</span>
        <button className="tool" disabled={locked} onClick={()=>{setPhoto(null);setFailed(false);setAttempt(attempt+1)}}>Coba lagi</button>
    </div>
    if(!photo)return <div className="rss-status dim" role="status">Memuat foto RSS…</div>
    return <button className="tool rss-option" disabled={locked} aria-pressed={selected}
        onClick={()=>onUse(photo)}>
        <img alt="" width="88" height="52" src={photo.src} onError={()=>setFailed(true)}/>
        <span>Foto RSS {index+1}<small>{selected?'Atur posisi':'Pakai di slide '+slide}</small></span>
    </button>
}
const paths = {
    photo:'M3 4h18v16H3z M3 18l6-7 4 4 3-3 5 6 M16 8h.1',
    crop:'M6 2v16h16 M2 6h16v16',
    reset:'M3 4v6h6 M3 10a9 9 0 1 1 1 7',
    move:'M12 2v20 M2 12h20 M9 5l3-3 3 3 M9 19l3 3 3-3 M5 9l-3 3 3 3 M19 9l3 3-3 3',
    left:'M15 5l-7 7 7 7',right:'M9 5l7 7-7 7',
    down:'M12 3v12 M7 10l5 5 5-5 M4 15v5h16v-5',
    copy:'M8 8h12v13H8z M4 16H3V3h12v1',
    render:'M20 4v6h-6 M4 20v-6h6 M20 10A8 8 0 0 0 5 7 M4 14a8 8 0 0 0 15 3',
    pen:'M4 16L17 3l4 4L8 20l-5 1z M14 6l4 4',
    check:'M4 12l5 5L20 6',
}
function Icon({name}:{name:keyof typeof paths}) {
    return <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round"><path d={paths[name]}/></svg>
}
async function resizePhoto(file:File){
    if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>12*1024*1024)throw Error()
    const image=await createImageBitmap(file)
    const canvas=document.createElement('canvas')
    try{
        const ratio=Math.min(1,2048/Math.max(image.width,image.height))
        canvas.width=Math.round(image.width*ratio)
        canvas.height=Math.round(image.height*ratio)
        if(Math.min(canvas.width,canvas.height)<100)throw Error()
        const ctx=canvas.getContext('2d')!
        ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height)
        ctx.drawImage(image,0,0,canvas.width,canvas.height)
    }finally{image.close()}
    for(const quality of [.9,.78,.6,.45]){
        const blob=await new Promise<Blob|null>(done=>canvas.toBlob(done,'image/jpeg',quality))
        if(blob&&blob.size<=1024*1024)return new File([blob],'slide.jpg',{type:'image/jpeg'})
    }
    throw Error()
}
function Cropper({src,crop,onChange,ready,full}:{src:string;crop:Crop;onChange:(p:Crop)=>void;ready:(ok:boolean)=>void;full:boolean}) {
    const [size,setSize]=useState<{w:number;h:number}|null>(null)
    const [failed,setFailed]=useState(false)
    const drag=useRef<{x:number;y:number;start:Crop;pointer:number}|null>(null)
    const aspect=size?size.h/size.w:780/1080
    const ratio=full?16/9:.5
    const scale=crop.zoom/100*Math.max(1,ratio/aspect)
    const excessX=scale-1, excessY=Math.max(0,scale*aspect-ratio)
    const limit=(v:number)=>Math.max(0,Math.min(1000,Math.round(v)))
    const safe=size && size.w/scale>=1080
    return <>
        <div className={full?'crop-plane portrait':'crop-plane'} tabIndex={0} role="group" aria-label="Posisi foto. Gunakan tombol panah untuk menggeser."
            onPointerDown={e=>{
                if(!size||!e.isPrimary)return
                e.currentTarget.setPointerCapture(e.pointerId)
                drag.current={x:e.clientX,y:e.clientY,start:crop,pointer:e.pointerId}
            }}
            onLostPointerCapture={()=>{drag.current=null}}
            onPointerMove={e=>{
                const d=drag.current
                if(!d||d.pointer!==e.pointerId)return
                const width=e.currentTarget.clientWidth
                onChange({...crop,x:excessX?limit(d.start.x-(e.clientX-d.x)*1000/(width*excessX)):500,
                    y:excessY?limit(d.start.y-(e.clientY-d.y)*1000/(width*excessY)):500})
            }}
            onKeyDown={e=>{
                const step=e.shiftKey?100:25
                const dx=e.key==='ArrowLeft'?step:e.key==='ArrowRight'?-step:0
                const dy=e.key==='ArrowUp'?step:e.key==='ArrowDown'?-step:0
                if(dx||dy){e.preventDefault();onChange({...crop,x:excessX?limit(crop.x+dx):500,y:limit(crop.y+dy)})}
            }}>
            <img src={src} alt="Area potong foto" width="1080" height="780" draggable={false}
                style={{width:scale*100+'%',left:-excessX*crop.x/10+'%',top:-excessY*crop.y/(10*ratio)+'%'}}
                onLoad={e=>{setSize({w:e.currentTarget.naturalWidth,h:e.currentTarget.naturalHeight});ready(true)}}
                onError={()=>{setFailed(true);ready(false)}}/>
            <span className="drag-note"><Icon name="move"/>{failed?'Foto gagal dimuat':size?'Geser untuk atur posisi':'Memuat foto…'}</span>
        </div>
        <div className="zoom-row">
            <label htmlFor="zoom">Zoom</label>
            <input id="zoom" type="range" min="100" max="300" value={crop.zoom} disabled={!size}
                onChange={e=>onChange({...crop,zoom:Number(e.target.value)})}/>
            <output htmlFor="zoom">{crop.zoom}%</output>
            <button className="tool" aria-label="Reset posisi dan zoom" disabled={!size} onClick={()=>onChange(center)}><Icon name="reset"/></button>
        </div>
        {size && <p className="dim">Foto {size.w}×{size.h} px · <span className={safe?'quality':'warning'}>{safe?'Resolusi cukup':'Gambar diperbesar'}</span></p>}
    </>
}

function Studio({row,reviewer}:{row:Run;reviewer:boolean}) {
    const rev=row.revision
    const [checked,setChecked]=useState(false)
    const [rights,setRights]=useState(false)
    const desk=useRef<HTMLElement>(null)
    const [busy,setBusy]=useState('')
    const [error,setError]=useState('')
    const [info,setInfo]=useState('')
    const [index,setIndex]=useState(0)
    const [draft,setDraft]=useState<Copy>(rev.copy)
    const [proposal,setProposal]=useState<Copy|null>(null)
    const [position,setPosition]=useState(false)
    const [crop,setCrop]=useState<Crop|null>(rev.crop)
    const initial=():Record<number,Photo>=>Object.fromEntries(Object.entries(rev.photos??{}).map(([key,position])=>[key,{position,src:'/pipeline/photo/'+rev.id+'/'+key,savedRss:rev.rssSlides?.[Number(key)]}]))
    const [photos,setPhotos]=useState(initial)
    const urls=useRef(new Set<string>())
    useEffect(()=>()=>{urls.current.forEach(url=>URL.revokeObjectURL(url))},[])
    const number=index+1
    const original=()=>rev.slides.map((_,i)=>i+1)
    const [order,setOrder]=useState(original)
    const savedSlide=rev.copy.slides[order[index]-1]
    const headlines=rev.headlineOptions?.[order[index]]??[]
    const count=order.length
    const cover=order[index]>0&&order[index]===(rev.coverIndex??1)
    const [styles,setStyles]=useState<Record<number,Style>>({...rev.styles})
    const style=styles[number]
    const terms=(style?.highlight??'').toLowerCase().split(',').map(s=>s.trim()).filter(Boolean)
    function design(patch:Partial<Style>){
        setStyles({...styles,[number]:{...(style??{template:'blue',highlight:''}),...patch}})
        setChecked(false);setError('');setInfo('')
    }
    const photo=photos[number]
    const src=photo?.src||(cover&&rev.hasCover?'/pipeline/cover/'+rev.id:'')
    const uploads=Object.fromEntries(Object.entries(photos).flatMap(([i,p])=>p.file?[[i,p.file] as const]:[]))
    const rss=Object.fromEntries(Object.entries(photos).flatMap(([i,p])=>p.rss?[[i,p.rss] as const]:[]))
    const removed=order.flatMap((old,i)=>rev.photos?.[old]&&!photos[i+1]?[i+1]:[])
    const positions=Object.fromEntries(Object.entries(photos).map(([i,p])=>[i,p.position]))
    async function upload(file:File){
        setBusy('photo');setError('');setInfo('')
        try{
            const jpeg=await resizePhoto(file)
            const url=URL.createObjectURL(jpeg)
            urls.current.add(url)
            setPhotos({...photos,[number]:{file:jpeg,src:url,position:center}})
            setReady(false);setPosition(true);setChecked(false)
        }catch{setError('Gunakan JPEG, PNG atau WebP maksimal 12 MB. Pilih foto yang lebih kecil jika masih gagal.')}
        finally{setBusy('')}
    }
    const [ready,setReady]=useState(false)
    const [loaded,setLoaded]=useState(0)
    const [broken,setBroken]=useState(0)
    const [download,setDownload]=useState(false)
    const edit=reviewer && rev.studio
    const returned=row.status==='review_changes_requested'
    const dirty=count!==rev.slides.length||order.some((old,i)=>old!==i+1)||JSON.stringify(styles)!==JSON.stringify({...rev.styles}) || JSON.stringify(draft)!==JSON.stringify(rev.copy) || JSON.stringify(crop)!==JSON.stringify(rev.crop) ||
        !!Object.keys(uploads).length || !!Object.keys(rss).length || removed.length>0 || Object.entries(photos).some(([i,p])=>JSON.stringify(p.position)!==JSON.stringify(rev.photos[Number(i)]))
    useEffect(()=>{if(dirty||position||proposal)setRights(false)},[dirty,position,proposal])
    const slide=draft.slides[index]
    const master=rev.slides[order[index]-1]
    const saved='/pipeline/master/'+master
    const locked=!!busy||!!proposal
    useEffect(()=>{
        if(!dirty&&!proposal)return
        const warn=(event:BeforeUnloadEvent)=>event.preventDefault()
        window.addEventListener('beforeunload',warn)
        const off=router.on('before',e=>{
            if(e.detail.visit.method==='get'&&!confirm('Tinggalkan perubahan yang belum disimpan?'))return false
        })
        return ()=>{window.removeEventListener('beforeunload',warn);off()}
    },[dirty,proposal])
    function change(copy:Copy){setChecked(false);setDraft(copy);setError('');setInfo('')}
    function choose(i:number){setIndex(i);setPosition(false);setReady(false);setInfo('')}
    function arrange(action:'add'|'delete'|'left'|'right'){
        const ids=order.map((_,i)=>i)
        let next=index
        if(action==='add'){
            if(count>=20)return
            next=index+1
            ids.splice(next,0,-1)
        }else if(action==='delete'){
            if(count===1||!confirm('Hapus slide '+number+' dari draf ini? Revisi tersimpan tetap tersedia sampai Anda menyimpan.'))return
            ids.splice(index,1)
            next=Math.min(index,count-2)
        }else{
            next=index+(action==='left'?-1:1)
            if(next<0||next>=count)return
            ids.splice(next,0,...ids.splice(index,1))
        }
        const remap=<T,>(items:Record<number,T>)=>Object.fromEntries(ids.flatMap((old,i)=>items[old+1]?[[i+1,items[old+1]] as const]:[]))
        setPhotos(remap(photos))
        setStyles(remap(styles))
        setOrder(ids.map(i=>order[i]??0))
        change({...draft,slides:ids.map((old,i)=>({...(draft.slides[old]??{title:'',body:''}),index:i+1}))})
        choose(next)
    }
    function updateSlide(field:'title'|'body',value:string){
        change({...draft,slides:draft.slides.map((s,i)=>i===index?{...s,[field]:value}:s)})
    }
    function send(action:string) {
        if(busy)return
        if(action==='save'){
            const empty=draft.slides.findIndex(s=>!s.title.trim()||!s.body.trim())
            if(empty>=0){choose(empty);setError('Lengkapi judul dan isi slide '+(empty+1)+'.');return}
            if(Object.values(uploads).reduce((sum,f)=>sum+f.size,0)>7*1024*1024){setError('Total foto baru melebihi 7 MB. Simpan foto dalam beberapa revisi.');return}
        }
        const decide=['approved','changes_requested'].includes(action)
        if(decide && (!checked||dirty||position||proposal||(action==='approved'&&!rights)||!window.confirm(action==='approved'?'Setujui revisi tersimpan tanpa menerbitkan?':'Kembalikan ke editor?')))return
        setBusy(action);setError('');setInfo('')
        const data=decide?{checked,rights,digest:rev.digest,decision:action}:{digest:rev.digest,action,
            ...(action==='save'?{copy:Object.keys(uploads).length?JSON.stringify(draft):draft,
                ...(Object.keys(rss).length?{rss}:{}),
                ...(Object.keys(uploads).length?{photos:uploads}:{}),positions,clear:removed,styles,order,
                ...(position&&!photo&&cover?{crop:crop??center}:crop?{crop}:{})}:{})}
        router.post('/pipeline/'+(decide?'review':'studio')+'/'+rev.id,data,{
            preserveScroll:true,
            onSuccess:page=>{
                if(action==='generate'){
                    const result=page.props.suggestion as {id:number;copy:Copy}|null
                    if(result?.id===rev.id){setProposal(result.copy);setChecked(false)}
                    else setError('Saran tidak tersedia. Periksa revisi terbaru.')
                }
            },
            onError:errors=>setError(String(Object.values(errors)[0])),
            onFinish:()=>setBusy(''),
        })
    }
    async function copyCaption(){
        setError('');setInfo('')
        try{await navigator.clipboard.writeText([draft.caption,draft.hashtags.join(' ')].join('\n\n').trim());setInfo('Caption dan tagar disalin.')}
        catch{setError('Clipboard tidak tersedia. Salin teks dari kolom caption.')}
    }
    async function saveFile(all:boolean){
        setDownload(true);setInfo('Menyiapkan unduhan…');setError('')
        try{
            const response=await fetch(all?'/pipeline/archive/'+rev.id:saved,{redirect:'error'})
            if(!response.ok||!response.headers.get('Content-Type')?.startsWith(all?'application/zip':'image/jpeg'))throw Error()
            const href=URL.createObjectURL(await response.blob())
            const a=document.createElement('a')
            a.href=href;a.download='radar-'+rev.candidate+'-r'+rev.revision_no+(all?'.zip':'-'+(index+1)+'.jpg')
            a.click();setTimeout(()=>URL.revokeObjectURL(href),30000);setInfo('Unduhan dimulai.')
        }catch{setInfo('');setError('Unduhan gagal. Periksa sesi atau muat ulang revisi.')}
        finally{setDownload(false)}
    }
    return <div className="studio-body">
        <section ref={desk} aria-label="Pratinjau slide" className="photo-desk">
            <div className="mode-switch">
                <button aria-pressed={!position} onClick={()=>choose(index)}><Icon name="photo"/>Hasil render</button>
                {edit&&<button aria-pressed={position} disabled={!!busy} onClick={()=>{setPosition(true);setChecked(false)}}><Icon name="crop"/>Atur posisi foto</button>}
            </div>
            <fieldset disabled={!!busy} className="stage">
                {position&&!src?<div className="empty-photo">Slide {number} tanpa foto</div>:position?<Cropper key={src} full={style?.template==='full'} src={src} crop={photo?.position??crop??center} ready={setReady}
                    onChange={p=>{if(!busy){if(photo)setPhotos({...photos,[number]:{...photo,position:p}});else setCrop(p);setChecked(false);setError('')}}}/>:
                    !master?<div className="empty-photo">{slide.title||'Slide baru'} · Belum dirender</div>:<a className="master" href={saved} target="_blank" rel="noopener noreferrer">
                        <img src={saved} key={master} alt={'Perbesar slide tersimpan '+(index+1)} width="1080" height="1920" fetchPriority="high"
                            onLoad={()=>setLoaded(master)} onError={()=>setBroken(master)}/>
                        {loaded!==master&&<span>{broken===master?'Gambar gagal dimuat':'Memuat slide…'}</span>}
                    </a>}
                {index>0&&<button className="step prev" aria-label="Slide sebelumnya" onClick={()=>choose(index-1)}><Icon name="left"/></button>}
                {index<count-1&&<button className="step next" aria-label="Slide berikutnya" onClick={()=>choose(index+1)}><Icon name="right"/></button>}
            </fieldset>
            <div className="frames">{order.map((old,i)=>
                <button key={i} disabled={!!busy} aria-label={'Slide '+(i+1)} aria-pressed={i===index} onClick={()=>choose(i)}>
                    {old||photos[i+1]?<img alt="" width="1080" height="1920" src={photos[i+1]?.file||photos[i+1]?.rss?photos[i+1].src:'/pipeline/master/'+rev.slides[old-1]}/>:<small>Baru</small>}<span>{i+1}</span>
                </button>)}</div>
            {edit&&<fieldset className="studio-tools order-tools" disabled={locked}>
                <button className="tool" disabled={index===0} aria-label="Pindah lebih awal" onClick={()=>arrange('left')}><Icon name="left"/></button>
                <button className="tool" disabled={number===count} aria-label="Pindah lebih akhir" onClick={()=>arrange('right')}><Icon name="right"/></button>
                <button className="tool" disabled={count>=20} onClick={()=>arrange('add')}>Tambah slide</button>
                <button className="tool text-danger" disabled={count===1} onClick={()=>arrange('delete')}>Hapus slide</button>
            </fieldset>}
            {edit&&<div className="photo-actions">
                {rev.canUpload&&<div className="rss-strip" role="group" aria-label={'Pilihan foto slide '+number}>
                    {rev.rssOptions?.length?rev.rssOptions.map(i=><RssOption key={i} revision={rev.id} index={i}
                        slide={number} locked={locked} selected={(photo?.rss?.index??photo?.savedRss)===i}
                        onUse={choice=>{
                            if((photo?.rss?.index??photo?.savedRss)!==i){
                                setPhotos({...photos,[number]:choice})
                                setReady(false)
                            }
                            setPosition(true);setChecked(false);setError('');setInfo('')
                            requestAnimationFrame(()=>desk.current?.querySelector<HTMLElement>('.crop-plane')?.focus())
                        }}/>):<p className="dim">Tidak ada foto RSS untuk berita ini.</p>}
                </div>}
                {rev.canUpload&&<label className="tool">{photo?'Ganti foto':'Unggah foto'} · Slide {number}
                    <input className="sr-only" disabled={locked} type="file" accept="image/jpeg,image/png,image/webp" onChange={e=>{
                        const file=e.target.files?.[0];e.target.value='';if(file)void upload(file)
                    }}/>
                </label>}
                {photo&&<button className="tool" disabled={locked} onClick={()=>{
                    const next={...photos};delete next[number];setPhotos(next);setChecked(false);choose(index)
                    if(!cover&&style?.template==='full')design({template:'black'})
                    if(cover)setCrop(null)
                }}>{cover?'Pulihkan sampul':'Hapus foto'}</button>}
                <p className="dim">{rev.canUpload?'Gunakan foto berizin. JPEG, PNG atau WebP hingga 12 MB.':'Unggah foto memerlukan izin media.'}</p>
            </div>}
            {edit&&<button className="tool primary wide" disabled={locked||(position&&!!src&&!ready)} onClick={()=>send('save')}>
                <Icon name="render"/>{position?'Terapkan & render ulang':dirty?'Simpan & render ulang':'Render ulang'}
            </button>}
            <div className="studio-tools">
                {reviewer&&<button className="tool" disabled={download} onClick={()=>saveFile(true)}><Icon name="down"/>Unduh semua ({rev.slides.length})</button>}
                <button className="tool" aria-label={'Unduh slide '+(index+1)} disabled={download||!master} onClick={()=>saveFile(false)}><Icon name="down"/>Slide {index+1}</button>
                <button className="tool" onClick={copyCaption}><Icon name="copy"/>Salin caption + tagar</button>
                {edit&&<button className="tool" disabled={locked} onClick={()=>send('generate')}><Icon name="pen"/>Tulis ulang dengan AI</button>}
            </div>
            <div role="status" className="feedback">{busy?(busy==='photo'?'Menyiapkan foto…':busy==='generate'?'Hermes sedang menulis usulan…':busy==='save'?'Memeriksa teks dan merender revisi…':'Menyimpan keputusan…'):info}</div>
            {error&&<p role="alert" className="text-danger">{error}</p>}
            {dirty&&<p className="dim">Pratinjau render dan unduhan memakai revisi tersimpan.</p>}
        </section>
        <div className="studio-edit">
            {proposal&&<section className="sheet suggestion">
                <h2>Usulan AI</h2>
                {proposal.slides.map(s=><p key={s.index}><strong>{s.index}. {s.title}</strong><br/>{s.body}</p>)}
                <p>{proposal.caption}</p><p>{proposal.hashtags.join(' ')}</p>
                <div className="studio-tools"><button className="tool primary" onClick={()=>{
                    if(count!==proposal.slides.length&&!confirm('Gunakan '+proposal.slides.length+' slide usulan AI? Jumlah slide draf akan mengikuti usulan.'))return
                    setOrder(proposal.slides.map((_,i)=>order[i]??0))
                    setPhotos(Object.fromEntries(Object.entries(photos).filter(([key])=>Number(key)<=proposal.slides.length)))
                    setStyles(Object.fromEntries(Object.entries(styles).filter(([key])=>Number(key)<=proposal.slides.length).map(([key,s])=>[key,{...s,highlight:''}])))
                    choose(0);change(proposal);setProposal(null)
                }}>Gunakan usulan</button>
                    <button className="tool" onClick={()=>setProposal(null)}>Abaikan</button></div>
            </section>}
            <section className="sheet">
                <div className="line"><h2>{returned?'Perlu revisi':'Tinjauan redaksi'}</h2><span className="dim">Revisi {rev.revision_no}</span></div>
                <h3>{row.title}</h3>
                {rev.sources.map((s,i)=><a className="source" key={s.canonical_url} href={s.canonical_url} rel="noopener noreferrer" target="_blank">
                    {i===0?'Sumber utama · '+(URL.canParse(s.canonical_url)?new URL(s.canonical_url).hostname:s.title):s.title}
                </a>)}
                {reviewer&&!returned&&<fieldset disabled={locked||dirty||position} className="review-actions">
                    <label><input type="checkbox" checked={checked} onChange={e=>setChecked(e.target.checked)}/>Saya sudah memeriksa sumber, fakta, semua slide dan caption tersimpan.</label>
                    <label><input type="checkbox" checked={rights} onChange={e=>setRights(e.target.checked)}/>Saya memastikan redaksi memiliki hak penggunaan semua gambar dalam revisi ini.</label>
                    {!!Object.keys(rev.rssSlides??{}).length&&<p className="dim">Foto RSS di slide {Object.keys(rev.rssSlides!).join(', ')}. Periksa izin dan ketentuan atribusi penerbit.</p>}
                    <div className="studio-tools">
                        <button className="tool" disabled={!checked||!rights} onClick={()=>send('approved')}><Icon name="check"/>Setujui tanpa menerbitkan</button>
                        <button className="tool" disabled={!checked} onClick={()=>send('changes_requested')}>Minta revisi</button>
                    </div>
                </fieldset>}
                {position&&<p className="dim">Buka Hasil render untuk meninjau revisi tersimpan.</p>}
            </section>
            {!!rev.claims?.length&&<ClaimList claims={rev.claims} dirty={dirty}/>}
            {edit?<fieldset className="editor-fields" disabled={locked}>
                <section className="sheet">
                    <div className="line"><h2>Slide {number} dari {count} · {index===0?'Sampul':number===count?'Penutup':'Isi'}</h2><span className={dirty?'text-mark':'dim'}>{dirty?'Belum disimpan':'Tersimpan'}</span></div>
                    <fieldset className="slide-design">
                        <legend>Template</legend>
                        <div className="studio-tools">
                            {(['blue','black','full'] as const).map(t=><button className="tool" key={t}
                                disabled={t==='full'&&!src} aria-pressed={style?.template===t}
                                onClick={()=>design({template:t})}>
                                <span aria-hidden="true" className={'sample '+t}/>
                                {t==='blue'?'Foto 2:1 + biru':t==='black'?'Foto 2:1 + hitam':'Foto penuh'}
                            </button>)}
                        </div>
                        {!style&&<p className="dim">Desain lama dipertahankan sampai Anda memilih template atau sorotan.</p>}
                        {!src&&<p className="dim">Tanpa foto, slide hanya menampilkan teks. Unggah gambar untuk foto penuh.</p>}
                    </fieldset>
                    <label>Judul slide<input maxLength={70} value={slide.title} onChange={e=>updateSlide('title',e.target.value)}/></label>
                    {savedSlide && headlines.length>0 && (slide.body===savedSlide.body
                        ? <fieldset className="headline-options">
                            <legend>Alternatif judul · Content Creative</legend>
                            {[savedSlide.title,...headlines].map((title,i)=>
                                <button key={title} type="button" className="tool" aria-pressed={slide.title===title}
                                    onClick={()=>updateSlide('title',title)}>
                                    <span>{i===0?'Tersimpan':String(i).padStart(2,'0')}</span>
                                    <strong>{title}</strong>
                                    <span aria-hidden="true">{slide.title===title?'✓':''}</span>
                                </button>)}
                        </fieldset>
                        : <p className="dim">Isi slide berubah. Pilihan judul hanya berlaku untuk teks yang sudah diperiksa.</p>)}
                    <label>Isi slide<textarea rows={4} maxLength={220} value={slide.body} onChange={e=>updateSlide('body',e.target.value)}/></label>
                    <p className="count">{slide.body.length}/220 karakter</p>
                    <label>Kata yang disorot<input maxLength={150} value={style?.highlight??''} placeholder="Pisahkan kata atau frasa dengan koma" onChange={e=>design({highlight:e.target.value})}/></label>
                    {terms.some(t=>![slide.title,slide.body].some(v=>v.toLowerCase().includes(t)))&&<p className="text-danger">Ada sorotan yang tidak ditemukan dalam judul atau isi.</p>}
                    {style&&<div className={'type-proof '+style.template} aria-label="Pratinjau teks">
                        {src&&<div className="proof-image" style={{backgroundImage:'url("'+src+'")'}}/>}
                        <strong>{marked(slide.title,terms)}</strong>
                        <p>{marked(slide.body,terms)}</p>
                    </div>}
                </section>
                <section className="sheet">
                    <h2>Caption dan tagar</h2>
                    <label>Caption<textarea rows={6} maxLength={1200} value={draft.caption} onChange={e=>change({...draft,caption:e.target.value})}/></label>
                    <p className="count">{draft.caption.length}/1200 karakter</p>
                    <label>Tagar<input value={draft.hashtags.join(' ')} onChange={e=>change({...draft,hashtags:e.target.value.split(' ')})} onBlur={()=>change({...draft,hashtags:draft.hashtags.filter(Boolean)})}/></label>
                    <p className="dim">Hermes memeriksa teks lewat Groq, Gemini, atau OpenRouter Free. Jangan masukkan data pribadi atau rahasia.</p>
                    <div className="studio-tools">
                        <button className="tool primary" disabled={!dirty||(position&&!!src&&!ready)} onClick={()=>send('save')}>Simpan & render ulang</button>
                        <button className="tool" disabled={!dirty} onClick={()=>{change(rev.copy);setOrder(original());setStyles({...rev.styles});setPhotos(initial());setCrop(rev.crop);choose(Math.min(index,rev.slides.length-1))}}>Batalkan edit</button>
                    </div>
                </section>
            </fieldset>:<section className="sheet"><h2>Caption</h2><p className="whitespace-pre-line">{draft.caption}</p><p>{draft.hashtags.join(' ')}</p></section>}
            <details className="sheet"><summary>Riwayat pemrosesan</summary>{row.steps.map((s,i)=><p key={i}>{s.stage} · {s.status}</p>)}</details>
        </div>
    </div>
}

export default function Pipeline({row,reviewer}:{row:Run;reviewer:boolean}) {
    const rev=row?.revision
    return <AppLayout title="Editorial Studio">
        <div className="studio">
            <div className="studio-heading">
                <Link href="/pipeline"><Icon name="left"/>Antrean Berita</Link>
                <h1>Editorial Studio</h1>
                <p>{rev&&'Radar #'+rev.candidate+' · '}Publikasi otomatis nonaktif</p>
            </div>
            {rev?.slides.length>0&&rev.copy.slides.length===rev.slides.length?<Studio key={rev.id} row={row} reviewer={reviewer}/>:<p role="status">Slide belum tersedia. Periksa antrean berita.</p>}
        </div>
    </AppLayout>
}
