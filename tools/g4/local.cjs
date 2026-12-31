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
    if (!ajv.validate(JSON.parse(fs.readFileSync(file,'utf8')), input)) process.exit(3)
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
    const canvas = createCanvas(1080,cover?780:1920)
    const c=canvas.getContext('2d')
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
        if(cover && input.neutral){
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
        }else{
            const i=input.index
            if(!Number.isInteger(i)||i<1||i>5||input.brand!=='AI NEWSROOM') throw Error('invalid')
            rect(0,0,1080,1920,0,ink)
            rect(88,102,38,38,9,coral);text(input.brand,149,135,36,paper)
            text(input.neutral?'RADAR BERITA':'LAYANAN KOTA',690,134,32,mint)
            let y=535
            if(i===1){
                const img=await loadImage(Buffer.from(input.cover,'base64'))
                if(img.width!==1080||img.height!==780) throw Error('invalid')
                c.drawImage(img,0,224,1080,780);y=1110
            }else{
                text('0'+i,78,438,212,mint)
                for(let j=0;j<5;j++)rect(88+j*182,490,162,11,5,j<i?coral:'#31525a')
                y=713
            }
            y=block(input.title,y,i===1?64:76,paper,true)
            y=block(input.body,y+37,i===1?40:51,mint,false)
            if(y>1690)throw Error('overflow')
            rect(88,1710,904,3,1,'#41616b')
            text('DRAF   /   SATU SUMBER',88,1800,32,coral)
            text('0'+i+'   /   05',798,1800,32,paper)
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
