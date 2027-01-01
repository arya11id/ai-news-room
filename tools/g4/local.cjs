'use strict'
const fs = require('node:fs')
const path = require('node:path')
const root = path.resolve(__dirname,'../../../g4-runtime')
const deps = root+'/js/node_modules/'
const input = JSON.parse(fs.readFileSync(0,'utf8'))
if (process.argv[2]==='validate') {
    const Ajv = require(deps+'ajv/dist/2020').default
    const ajv = new Ajv({strict:true,allErrors:false})
    require(deps+'ajv-formats')(ajv)
    const version = input.schema_version
    if (!/^[a-z_]+\.v[12]$/.test(version)) process.exit(2)
    const file = path.resolve(__dirname,'../../app/Contracts/AgentOutputs',version+'.json')
    const schema=JSON.parse(fs.readFileSync(file,'utf8'))
    const count=input.expectedSlides??5
    delete input.expectedSlides
    if(!Number.isInteger(count)||count<1||count>20)process.exit(3)
    const fields=schema.properties.output.properties
    const list=fields.slides??fields.slide_plan
    if(list)list.minItems=list.maxItems=count
    if(fields.slides)fields.slides.items.properties.index.maximum=count
    if (!ajv.validate(schema, input)) process.exit(3)
    process.stdout.write('valid')
} else if (process.argv[2]==='fixture') {
    const {createCanvas} = require(deps+'@napi-rs/canvas')
    const t = JSON.parse(fs.readFileSync(path.join(__dirname,'editorial.json'),'utf8'))
    if(t.scope!=='synthetic_only'||t.width!==1080||t.height!==1920||t.slides.length!==5) process.exit(2)
    const canvas = createCanvas(t.width,t.height)
    const c = canvas.getContext('2d')
    c.fillStyle=t.background;c.fillRect(0,0,1080,1920)
    c.fillStyle=t.accent;c.fillRect(90,118,84,12)
    c.font='bold 32px DejaVu Sans';c.fillText(t.brand,90,210)
    function write(value,y,font,step) {
        c.font=font
        let line=''
        for (const word of value.split(/\s+/)) {
            if(c.measureText(word).width>900) process.exit(4)
            if(c.measureText(line+' '+word).width>900) {c.fillText(line,90,y);y+=step;line=''}
            line=(line+' '+word).trim()
        }
        c.fillText(line,90,y)
        return y+step
    }
    c.fillStyle='#fff'
    let y=write(input.title,510,'bold 74px DejaVu Sans',90)
    c.fillStyle='#c6cdd7'
    if(write(input.body,y+68,'46px DejaVu Sans',64)>1650) process.exit(4)
    c.fillStyle=t.accent; c.font='bold 36px DejaVu Sans'
    c.fillText(t.footer+'     /     0'+input.index+'   —   05',90,1790)
    process.stdout.write(canvas.toBuffer('image/jpeg',90))
}
else if (['cover','editorial'].includes(process.argv[2])) {
    const {createCanvas,loadImage} = require(deps+'@napi-rs/canvas')
    const cover = process.argv[2]==='cover'
    const feed=!cover && input.profile==='instagram_feed'
    const pageHeight=feed?1350:1920
    const canvas = createCanvas(1080,cover?780:pageHeight)
    const c=canvas.getContext('2d')
    const total=input.total??5
    const number=n=>String(n).padStart(2,'0')
    const ink='#102c36', mint='#91e6cb', paper='#fff8ea', coral='#ff845d'
    function rect(x,y,w,h,r,color) {
        c.fillStyle=color;c.beginPath();c.roundRect(x,y,w,h,r);c.fill()
    }
    function disk(x,y,r,color) {c.fillStyle=color;c.beginPath();c.arc(x,y,r,0,Math.PI*2);c.fill()}
    function text(s,x,y,size,color,bold=true) {
        c.font=(bold?'bold ':'')+size+'px DejaVu Sans'
        c.fillStyle=color;c.fillText(s,x,y)
    }
    function block(s,y,size,color,bold) {
        const lines=[]
        c.font=(bold?'bold ':'')+size+'px DejaVu Sans'
        let buf=''
        for(const word of s.trim().split(/\s+/)){
            if(c.measureText(word).width>904) throw Error('overflow')
            if(c.measureText((buf+' '+word).trim()).width>904){lines.push(buf);buf=''}
            buf=(buf+' '+word).trim()
        }
        lines.push(buf)
        for(const line of lines){text(line,88,y,size,color,bold);y+=size*1.24}
        return y
    }
    ;(async()=>{
        if(cover && input.upload){
            const img=await loadImage(Buffer.from(input.upload,'base64'))
            if(img.width!==input.width||img.height!==input.height)throw Error('invalid photo')
            const scale=Math.min(1,2048/Math.max(img.width,img.height))
            const clean=createCanvas(Math.round(img.width*scale),Math.round(img.height*scale))
            clean.getContext('2d').drawImage(img,0,0,clean.width,clean.height)
            process.stdout.write(clean.toBuffer('image/jpeg',94))
            return
        }else if(cover && input.neutral){
            rect(0,0,1080,780,0,mint)
            disk(842,201,270,coral)
            c.save();c.translate(110,214);c.rotate(-0.12)
            rect(25,26,720,467,26,ink);rect(0,0,720,467,26,paper)
            rect(56,59,602,20,8,ink);rect(56,118,261,268,15,coral)
            for(let j=0;j<6;j++)rect(355,121+j*48,j===5?190:300,18,7,ink)
            c.restore()
            disk(846,558,155,ink);disk(846,558,112,mint);disk(846,558,81,ink);disk(846,558,35,paper)
        }else if(cover){
            rect(0,0,1080,780,0,mint);disk(784,218,152,coral)
            for(let i=0;i<11;i++)rect(i*106-16,310-(i%4)*47,92,340,6,'#58b59f')
            rect(0,600,1080,180,0,ink)
            for(let i=0;i<7;i++)rect(166*i,714,92,9,4,paper)
            rect(137,221,561,383,42,paper);rect(630,303,232,300,34,paper)
            rect(778,439,165,164,34,paper);rect(687,338,147,103,18,ink)
            rect(137,515,805,34,0,coral);rect(101,574,874,36,16,ink)
            for(const x of [288,779]){disk(x,600,86,ink);disk(x,600,50,paper);disk(x,600,22,coral)}
            for(const [x,y] of [[320,372],[372,320],[437,320],[489,372]])disk(x,y,26,ink)
            disk(405,405,55,ink);disk(364,432,35,ink);disk(446,432,35,ink)
            rect(696,266,67,37,12,coral)
        }else if(input.style||feed){
            const {template,highlight}=input.style||{template:'radar'}
            const full=template==='full'
            const photo=input.photo||input.cover
            const radar=feed&&template==='radar'
            if((!radar&&!['blue','black','full'].includes(template))||(!photo&&full)||input.brand!=='AI NEWSROOM')throw Error('layout')
            const lime=radar?mint:'#deff39'
            rect(0,0,1080,pageHeight,0,radar?ink:template==='blue'?'#214bea':'#101114')
            if(photo){
                const img=await loadImage(Buffer.from(photo,'base64'))
                const {x,y,zoom}=input.position||input.crop||{x:500,y:500,zoom:100}
                if(![x,y,zoom].every(Number.isInteger)||Math.min(x,y)<0||Math.max(x,y)>1000||zoom<100||zoom>300)throw Error('crop')
                const height=full?pageHeight:540
                const w=Math.min(img.width,img.height*1080/height)*100/zoom,h=w*height/1080
                c.drawImage(img,(img.width-w)*x/1000,(img.height-h)*y/1000,w,h,0,0,1080,height)
                if(full){
                    const shade=c.createLinearGradient(0,300,0,pageHeight)
                    shade.addColorStop(0,'rgba(0,0,0,0)')
                    shade.addColorStop(.28,'rgba(0,0,0,.78)')
                    shade.addColorStop(1,'rgba(0,0,0,.94)')
                    c.fillStyle=shade;c.fillRect(0,300,1080,pageHeight-300)
                }else rect(0,540,1080,10,0,lime)
            }
            rect(66,64,350,72,10,'#0a0b10')
            rect(88,90,20,20,5,lime)
            text(input.brand,124,112,31,'white')
            if(feed&&!photo){
                text(number(input.index),68,338,168,lime)
                for(let j=0;j<total;j++)rect(72+j*948/total,384,930/total,9,3,j<input.index?(radar?coral:lime):'#ffffff50')
            }
            const terms=(highlight||'').split(',').map(t=>t.trim().toLowerCase()).filter(Boolean)
            function lines(value,size,bold){
                c.font=(bold?'bold ':'')+size+'px DejaVu Sans'
                const words=value.trim().split(/\s+/),original=words.join(' ').toLowerCase()
                const marked=new Set()
                for(const t of terms){
                    for(let j=original.indexOf(t);j>=0;j=original.indexOf(t,j+t.length)){
                        for(let k=j;k<j+t.length;k++)marked.add(k)
                    }
                }
                const rows=[[]]
                let offset=0,x=0
                for(const word of words){
                    const width=c.measureText(word).width
                    if(width>934)return null
                    if(x+width>934){rows.push([]);x=0}
                    rows.at(-1).push({word,x,accent:marked.has(offset)||Array.from(word,(_,i)=>marked.has(i+offset)).some(Boolean)})
                    x+=width+c.measureText(' ').width;offset+=word.length+1
                }
                return rows
            }
            let fit=false
            for(let size=88;size>=40;size-=4){
                const bodySize=Math.max(34,Math.round(size*.57))
                const title=lines(input.title,size,true),body=lines(input.body,bodySize,false)
                if(!title||!body)continue
                const height=title.length*size*1.16+body.length*bodySize*1.34+44
                const bottom=feed?1206:1740
                const start=full?bottom-height:photo?(feed?590:640):460
                if(start<(full?(feed?575:760):0)||start+height>bottom)continue
                let y=start
                for(const [rows,font,bold] of [[title,size,true],[body,bodySize,false]]){
                    for(const row of rows){
                        for(const token of row)text(token.word,72+token.x,y+font,font,token.accent?lime:'white',bold)
                        y+=font*(bold?1.16:1.34)
                    }
                    y+=44
                }
                fit=true;break
            }
            if(!fit)throw Error('overflow')
            rect(72,pageHeight-(feed?110:140),936,2,0,'#bcc7dd')
            text(feed?'RADAR BERITA':'DRAF REDAKSI',72,pageHeight-(feed?48:70),30,'white')
            text(number(input.index)+' / '+number(total),870,pageHeight-(feed?48:70),30,lime)
        }else{
            const i=input.index
            if(!Number.isInteger(i)||i<1||i>total||total>20||input.brand!=='AI NEWSROOM') throw Error('invalid')
            rect(0,0,1080,1920,0,ink)
            rect(88,102,38,38,9,coral);text(input.brand,149,135,36,paper)
            text(input.neutral?'RADAR BERITA':'LAYANAN KOTA',690,134,32,mint)
            let y=535
            if(input.photo){
                const img=await loadImage(Buffer.from(input.photo,'base64'))
                const {x,y:top,zoom}=input.position
                if(![x,top,zoom].every(Number.isInteger)||Math.min(x,top)<0||Math.max(x,top)>1000||zoom<100||zoom>300)throw Error('invalid crop')
                const w=Math.min(img.width,img.height*2)*100/zoom,h=w/2
                c.drawImage(img,(img.width-w)*x/1000,(img.height-h)*top/1000,w,h,0,224,1080,540)
                y=874
            }else if(input.cover){
                const img=await loadImage(Buffer.from(input.cover,'base64'))
                if(img.width!==1080||img.height!==780) throw Error('invalid')
                if(input.crop){
                    const {x,y:top,zoom}=input.crop
                    if(![x,top,zoom].every(Number.isInteger)||Math.min(x,top)<0||Math.max(x,top)>1000||zoom<100||zoom>300)throw Error('invalid crop')
                    const w=1080*100/zoom,h=w/2
                    c.drawImage(img,(1080-w)*x/1000,(780-h)*top/1000,w,h,0,224,1080,540)
                    y=874
                }else{
                    c.drawImage(img,0,224,1080,780);y=1110
                }
            }else{
                text(number(i),78,438,212,mint)
                for(let j=0;j<total;j++)rect(88+j*910/total,490,810/total,11,5,j<i?coral:'#31525a')
                y=713
            }
            y=block(input.title,y,input.cover||input.photo?64:76,paper,true)
            y=block(input.body,y+37,input.cover||input.photo?40:51,mint,false)
            if(y>1690)throw Error('overflow')
            rect(88,1710,904,3,1,'#41616b')
            text('DRAF   /   SATU SUMBER',88,1800,32,coral)
            text(number(i)+'   /   '+number(total),798,1800,32,paper)
        }
        process.stdout.write(canvas.toBuffer('image/jpeg',92))
    })().catch(()=>{process.exitCode=1})
}
else if (process.argv[2]==='master') {
    const { chromium } = require('playwright')
    ;(async()=>{
        const browser = await chromium.launch({executablePath:root+'/tmp/chromium',chromiumSandbox:true,timeout:7000})
        try {
            const page = await browser.newPage({viewport:{width:1080,height:1920},deviceScaleFactor:1,offline:true,serviceWorkers:'block'})
            await page.route('**/*',r=>r.abort())
            await page.setContent(`<!doctype html><meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src data:; style-src 'unsafe-inline'">
<style>*{box-sizing:border-box}body{margin:0;background:#10151b;color:white;font-family:'DejaVu Sans',sans-serif}main{padding:96px;width:1080px;height:1920px;overflow:hidden;overflow-wrap:anywhere}header{font-size:34px;color:#e4ff42}img{margin-top:72px;width:888px;height:760px;object-fit:cover}h1{font-size:72px;line-height:1.13}p{font-size:46px;line-height:1.34}</style>
<main><header></header><h1></h1><p></p></main>`)
            await page.evaluate(async({title,body,index,cover,brand})=>{
                const header=document.querySelector('header')
                header.textContent=brand+'   /   '+index+' — 5'
                if(index===1){
                    const image=document.createElement('img')
                    image.src='data:image/jpeg;base64,'+cover
                    header.after(image)
                    await image.decode()
                }
                document.querySelector('h1').textContent=title
                document.querySelector('p').textContent=body
                await document.fonts.ready
                const el=document.querySelector('main')
                if(el.scrollHeight>1920 || el.scrollWidth>1080) throw Error('overflow')
            },input)
            process.stdout.write(await page.screenshot({type:'jpeg',quality:90}))
        } finally { await browser.close() }
    })().catch(()=>{process.exitCode=1})
} else process.exit(1)
