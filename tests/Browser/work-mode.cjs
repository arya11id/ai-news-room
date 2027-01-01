// Run from the isolated Chromium fixture directory with a Vite build as argument.
const fs=require('node:fs')
const assert=require('node:assert/strict')
const root=process.argv[2]
const entry=JSON.parse(fs.readFileSync(root+'/manifest.json','utf8'))['resources/js/app.tsx']
const files=fs.readdirSync(root+'/assets')
async function test(browser,width){
    const p=await browser.newPage({viewport:{width,height:850},hasTouch:width<768})
    p.setDefaultTimeout(4500)
    const errors=[],posts=[]
    p.on('pageerror',e=>errors.push(e.message))
    p.on('console',m=>{if(m.type()==='error')errors.push(m.text())})
    const automation={version:0,used:0,running:true,last:null,rss:15,settings:{
        enabled:true,mode:'manual',interval:60,start:7,end:22,poll:30,limit:3,minimum:70,priority:85}}
    const props={errors:{},user:{roles:['Admin'],radar:true,system:true},updated:0,automation,
        agents:[{code:'radar-kategori',task:'Klasifikasi',input:0,output:0,calls:0,errors:0,measured:0,runs:[],events:[]}]}
    const radar={errors:{},user:props.user,defaultFilters:{},defaultCategories:['lainnya'],filters:{categories:['lainnya']},
        categories:{lainnya:'Lainnya'},categoryCounts:{},articles:[],terms:[],sources:[],editorial:[],current:1,last:1,
        canRun:true,canSelect:true,run:null,articleCount:0,total:0,rssMinutes:null}
    await p.route('**/*',async r=>{
        const req=r.request(),url=new URL(req.url()),file=url.pathname.split('/').pop()
        if(url.hostname!=='fixture.invalid')return r.abort()
        if(files.includes(file))return r.fulfill({path:root+'/assets/'+file})
        if(req.method()==='POST'){
            if(url.pathname==='/agents/classify')return r.fulfill({status:204})
            assert.equal(url.pathname,'/agents/work-mode')
            const {version,...settings}=req.postDataJSON()
            posts.push(settings)
            if(posts.length===1)return r.abort()
            await new Promise(resolve=>setTimeout(resolve,220))
            Object.assign(automation,{version:version+1,settings,rss:settings.enabled?settings.poll:null})
            return r.fulfill({json:automation})
        }
        if(!['/agents','/radar'].includes(url.pathname))return r.abort()
        const isRadar=url.pathname==='/radar'
        const data={component:isRadar?'Radar':'Agents',url:url.pathname,version:null,props:isRadar?radar:props}
        if(req.headers()['x-inertia'])return r.fulfill({headers:{'X-Inertia':'true'},json:data})
        return r.fulfill({contentType:'text/html',body:'<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1">'+
            '<link rel="stylesheet" href="/'+entry.css[0]+'"><script data-page="app" type="application/json">'+JSON.stringify(data)+
            '</script><div id="app"></div><script type="module" src="/'+entry.file+'"></script>'})
    })
    await p.addInitScript(()=>{
        const http=window.fetch
        let n=0
        window.fetch=(path,...args)=>{
            if(String(path)==='/agents/work-mode'){
                n++
                if(n===1)return Promise.reject(new Error('offline'))
                if(n===4)return Promise.resolve(new Response('{}',{status:409}))
            }
            return http(path,...args)
        }
    })
    posts.push(null)
    const click=l=>width<768?l.tap():l.click()
    const get=(name)=>p.getByRole('button',{name,exact:true})
    const radio=v=>p.locator('input[value="'+v+'"][type="radio"]')
    const select=v=>click(radio(v).locator('..'))
    const field=v=>p.locator('#ai-'+v)
    const fits=()=>p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)
    const save=get('Simpan mode kerja'),cancel=get('Batalkan perubahan')
    await p.goto('https://fixture.invalid/agents')
    await click(p.getByRole('link',{name:'Mode kerja AI'}))
    assert(p.url().endsWith('#mode-ai'))
    await p.getByText(/Belum diatur/).waitFor()
    assert(await fits() && await field('minimum').isDisabled())
    await select('auto')
    assert(await field('priority').isDisabled() && await field('minimum').isEnabled())
    await select('semi')
    for(const [k,v] of Object.entries({minimum:72,priority:70,interval:45,limit:4,start:21,end:21})){
        await field(k).fill(String(v))
    }
    await click(save)
    await p.getByText('Jam berhenti harus berbeda dari jam mulai.').waitFor()
    await field('end').fill('5')
    await click(save)
    await p.getByText('Skor prioritas harus mencapai ambang.').waitFor()
    await field('priority').fill('86')
    await field('poll').selectOption('20')
    await click(save)
    await p.getByText(/Koneksi terputus/).waitFor()
    await save.focus()
    await p.keyboard.press('Shift+Tab')
    assert(await p.getByRole('checkbox').evaluate(e=>e===document.activeElement))
    await p.keyboard.press('Shift+Tab')
    assert(await field('poll').evaluate(e=>e===document.activeElement))
    await p.keyboard.press('Tab')
    await p.keyboard.press('Tab')
    assert(await save.evaluate(e=>e===document.activeElement&&getComputedStyle(e).outlineStyle!=='none'&&e.offsetHeight>=44))
    await p.keyboard.press('Enter')
    await get('Menyimpan…').waitFor()
    await p.getByText('Pengaturan tersimpan untuk seluruh redaksi.').waitFor()
    assert.deepEqual(posts[1],{mode:'semi',enabled:true,minimum:72,priority:86,interval:45,limit:4,start:21,end:5,poll:20})
    await select('manual')
    await click(cancel)
    assert(await radio('semi').isChecked())
    await click(p.getByRole('checkbox').locator('..'))
    assert(await field('poll').isDisabled())
    await click(save)
    await p.getByText(/Autopilot nonaktif/).waitFor()
    assert(!posts[2].enabled && await fits())
    await click(save)
    await p.getByText(/Pengaturan berubah/).waitFor()
    await click(p.getByRole('link',{name:'Muat ulang'}))
    await p.getByText(/Autopilot nonaktif/).waitFor()
    await p.goto('https://fixture.invalid/radar')
    await click(get('Nilai kategori sekarang'))
    await p.getByText(/Permintaan klasifikasi masuk antrean/).waitFor()
    assert(await fits())
    assert.deepEqual(errors,[])
    console.log(width,'PASS selection, numeric fields, intervals, disabled, keyboard, validation, offline, save, undo, conflict, classify, console')
    await p.close()
}
;(async()=>{
    const browser=await require(process.cwd()+'/launch.cjs')()
    try{for(const w of [320,390,768,1366])await test(browser,w)}
    finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})
