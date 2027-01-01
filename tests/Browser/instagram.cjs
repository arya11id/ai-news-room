// Isolated Chromium with synthetic slides. No route reaches a network.
const fs=require('node:fs')
const assert=require('node:assert/strict')
const root=process.argv[2]
const entry=JSON.parse(fs.readFileSync(root+'/manifest.json','utf8'))['resources/js/app.tsx']
const files=fs.readdirSync(root+'/assets')
const pth='/publikasi/instagram/865'
const slides=[1,2,3,4,5].map(i=>'/slide/'+i)
const account={id:8,name:'uji_lokal',digest:'a'.repeat(64)}
async function check(browser,width){
    const page=await browser.newPage({viewport:{width,height:900},hasTouch:width<768})
    page.setDefaultTimeout(4000)
    const errors=[],posts=[]
    page.on('pageerror',e=>errors.push(e.message))
    page.on('console',m=>{if(m.type()==='error')errors.push(m.text())})
    let state=null,available=true
    const fixture=()=>({component:'InstagramPublication',url:pth,version:null,
        props:{errors:{},user:{roles:['Admin'],radar:true},caption:'Berita uji belum diverifikasi secara independen.\n\n#Lokal',accounts:available?[account]:[],slides,state}})
    await page.route('**/*',async route=>{
        const req=route.request(),url=new URL(req.url()),file=url.pathname.split('/').pop()
        if(url.hostname!=='fixture.invalid')return route.abort()
        if(files.includes(file))return route.fulfill({path:root+'/assets/'+file})
        if(slides.includes(url.pathname))return route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="1080" height="1350"><rect width="1080" height="1350" fill="#102c36"/><text x="70" y="220" font-size="140" fill="white">Uji '+file+'</text></svg>'})
        if(url.pathname===pth+'/terbitkan'&&req.method()==='POST'){
            posts.push(req.postDataJSON())
            await new Promise(resolve=>setTimeout(resolve,200))
            return route.fulfill({status:202,json:{state:'queued'}})
        }
        if(url.pathname!==pth)return route.abort()
        return route.fulfill({contentType:'text/html',body:'<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1">'+
            '<link rel="stylesheet" href="/'+entry.css[0]+'"><script data-page="app" type="application/json">'+JSON.stringify(fixture())+
            '</script><div id="app"></div><script type="module" src="/'+entry.file+'"></script>'})
    })
    const button=name=>page.getByRole('button',{name,exact:true})
    const click=loc=>width<768?loc.tap():loc.click()
    const load=()=>page.goto('https://fixture.invalid'+pth)
    const fits=()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)
    await load()
    const next=button('Slide berikutnya'),prev=button('Slide sebelumnya'),open=button('Lanjut ke konfirmasi')
    const check=page.getByRole('checkbox'),send=button('Terbitkan sekarang')
    await next.waitFor()
    await page.getByText('Catatan redaksi.').waitFor()
    assert(await fits()&&await prev.isDisabled()&&await open.isDisabled())
    await click(page.getByRole('radio'))
    assert(await check.isDisabled())
    await click(next)
    await click(prev)
    for(let i=1;i<=5;i++){
        await click(button('Lihat slide '+i))
        await page.getByText('Sudah dilihat '+Math.max(i,2)+' dari 5',{exact:false}).waitFor()
    }
    assert(await next.isDisabled()&&await open.isDisabled())
    await click(check)
    await open.press('Enter')
    await send.waitFor()
    assert(await send.isDisabled()&&await fits())
    await click(button('Batal'))
    assert.equal(posts.length,0)
    await click(open)
    await page.getByRole('textbox').fill('TERBITKAN 864')
    assert(await send.isDisabled())
    await page.keyboard.press('Escape')
    await click(open)
    const input=page.getByRole('textbox')
    assert.equal(await input.inputValue(),'')
    await input.fill('TERBITKAN 865')
    await click(send)
    await page.getByText('Konfirmasi diterima.',{exact:false}).waitFor()
    assert.deepEqual(posts,[{account:8,digest:account.digest,reviewed:true,confirmation:'TERBITKAN 865'}])
    assert.equal(await open.count(),0)
    available=false
    await load()
    await page.getByRole('alert').waitFor()
    state='uncertain'
    await load()
    await page.getByText(/Status belum pasti/).waitFor()
    assert.equal(await open.count(),0)
    assert(await fits())
    assert.deepEqual(errors,[])
    console.log(width,'PASS private preview, consent, keyboard, cancel, single fake POST, holds, no overflow or console errors')
    await page.close()
}
;(async()=>{
    const browser=await require(process.cwd()+'/launch.cjs')()
    try{for(const w of [320,390,768,1366])await check(browser,w)}
    finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})
