// Run in the isolated browser directory, with the Vite build path as argument.
const fs=require('node:fs')
const assert=require('node:assert/strict')
const root=process.argv[2]
const entry=JSON.parse(fs.readFileSync(root+'/manifest.json','utf8'))['resources/js/app.tsx']
const files=fs.readdirSync(root+'/assets')
async function check(browser,width){
    const page=await browser.newPage({viewport:{width,height:860},hasTouch:width<768})
    page.setDefaultTimeout(4500)
    const errors=[],posts=[]
    page.on('pageerror',e=>errors.push(e.message))
    page.on('console',m=>{if(m.type()==='error')errors.push(m.text())})
    const item=(id,action)=>({id,candidate:id,started_at:'2027-01-01',title:'Pembukaan perpustakaan kota untuk umum',
        score:null,category:'Pendidikan',status:'g4_blocked',slide_count:7,recovery:{stage:action==='resume'?'Riset tren':'Cek fakta',
            note:'Periksa hasil percobaan terakhir.',action,label:action==='resume'?'Kendala teknis':'Perlu bukti'}})
    const data=[item(1,'resume'),item(2,'evidence')]
    const fixture={component:'Queue',url:'/pipeline?status=blocked',version:null,props:{
        errors:{},user:{roles:['Admin'],radar:true},tab:'blocked',items:{data,prev_page_url:null,next_page_url:null},
        totals:{all:2,blocked:2,running:0,selected:0,approved:0,review:0}}}
    await page.addInitScript(()=>{
        const fetchReal=window.fetch
        let offline=true
        window.fetch=(path,...args)=>{
            if(offline&&String(path).includes('/recover/')){offline=false;return Promise.reject(new Error('offline'))}
            return fetchReal(path,...args)
        }
    })
    await page.route('**/*',async route=>{
        const req=route.request(),url=new URL(req.url()),file=url.pathname.split('/').pop()
        if(url.hostname!=='fixture.invalid')return route.abort()
        if(files.includes(file))return route.fulfill({path:root+'/assets/'+file})
        if(req.method()==='POST'){
            posts.push(url.pathname)
            await new Promise(resolve=>setTimeout(resolve,250))
            data.shift()
            fixture.props.totals.blocked=data.length
            return route.fulfill({status:204})
        }
        if(url.pathname!=='/pipeline')return route.abort()
        if(req.headers()['x-inertia'])return route.fulfill({headers:{'X-Inertia':'true'},json:fixture})
        return route.fulfill({contentType:'text/html',body:'<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1">'+
            '<link rel="stylesheet" href="/'+entry.css[0]+'"><script data-page="app" type="application/json">'+JSON.stringify(fixture)+
            '</script><div id="app"></div><script type="module" src="/'+entry.file+'"></script>'})
    })
    await page.goto('https://fixture.invalid'+fixture.url)
    const resume=page.getByRole('button',{name:'Lanjutkan tahap Radar #1'})
    const evidence=page.getByRole('button',{name:'Cari pembanding Radar #2'})
    const fits=()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)
    await resume.waitFor()
    assert(await fits())
    await page.getByRole('link',{name:'Terhenti 2'}).click()
    await evidence.focus()
    await page.keyboard.press('Shift+Tab')
    assert(await resume.evaluate(b=>document.activeElement===b && getComputedStyle(b).outlineStyle!=='none'
        && getComputedStyle(b).cursor==='pointer' && b.offsetHeight>=44))
    await page.keyboard.press('Enter')
    await page.getByRole('alert').waitFor()
    await resume.press('Enter')
    await page.getByText('Mengantrekan…').waitFor()
    assert(await evidence.isDisabled())
    await resume.waitFor({state:'detached'})
    await page.getByText(/Tahap yang gagal masuk/).waitFor()
    if(width<768)await evidence.tap()
    else await evidence.click()
    await page.getByText(/Pencarian sumber pembanding masuk/).waitFor()
    await page.getByText(/Belum ada berita/).waitFor()
    assert(await fits())
    assert.deepEqual(posts,['/api/editorial/1/recover/resume','/api/editorial/2/recover/evidence'])
    assert.deepEqual(errors,[])
    console.log(width,'PASS filter, keyboard, offline, pending, resume, evidence, empty, width, console')
    await page.close()
}
;(async()=>{
    const browser=await require(process.cwd()+'/launch.cjs')()
    try{for(const w of [320,390,768,1366])await check(browser,w)}
    finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})
