// Run in the isolated Studio fixture directory with the built assets as argument.
const fs = require('node:fs')
const assert = require('node:assert/strict')
const assets = process.argv[2] + '/assets/'
const files = fs.readdirSync(assets)
const manifest=JSON.parse(fs.readFileSync(process.argv[2]+'/manifest.json','utf8'))['resources/js/app.tsx']
const entry = ext => (ext==='.js'?manifest.file:manifest.css[0]).split('/').pop()
const copy = {slides:[1,2].map(index=>({index,title:'Uji foto '+index,body:'Teks uji.'})),caption:'Uji',hashtags:[]}
const revision = {copy,id:1,candidate:1,revision_no:1,hasCover:true,crop:null,studio:true,canUpload:true,
    digest:'a'.repeat(64),slides:[1,2],sources:[],photos:{},rssOptions:[0]}
const fixture = {component:'Pipeline',url:'/pipeline/berita/1',version:null,props:{user:{roles:['Admin'],radar:true},
    errors:{},reviewer:true,row:{title:'Uji lokal',steps:[],revision,status:'needs_review'}}}
const html = () => '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width, initial-scale=1">'+
    '<link rel="stylesheet" href="/'+entry('.css')+'"></head><body><script data-page="app" type="application/json">'+
    JSON.stringify(fixture)+'</script><div id="app"></div><script type="module" src="/'+entry('.js')+'"></script></body></html>'
async function test(browser,width){
    const p = await browser.newPage({viewport:{width,height:890}})
    p.setDefaultTimeout(4500)
    let failed=true
    const errors=[],posts=[]
    p.on('console',m=>{if(m.type()==='error')errors.push(m.text().slice(0,120))})
    p.on('pageerror',e=>errors.push(e.message))
    p.on('dialog',d=>d.accept())
    await p.route('**/*',async r=>{
        const req=r.request(),path=new URL(req.url()).pathname,f=path.split('/').pop()
        if(files.includes(f))return r.fulfill({path:assets+f})
        if(req.method()==='POST'){
            posts.push(req.postDataJSON())
            return r.fulfill({headers:{'X-Inertia':'true'},json:fixture})
        }
        if(path==='/pipeline/rss-photo/1/0'){
            if(failed){failed=false;return r.fulfill({contentType:'text/plain',body:'fixture'})}
            await new Promise(resolve=>setTimeout(resolve,140))
            return r.fulfill({path:'cover.jpg',contentType:'image/jpeg',headers:{'X-Photo-Hash':'b'.repeat(64)}})
        }
        if(path.startsWith('/pipeline/master/'))return r.fulfill({path:f+'.jpg',contentType:'image/jpeg'})
        if(path.startsWith('/pipeline/cover/'))return r.fulfill({path:'cover.jpg',contentType:'image/jpeg'})
        if(path===fixture.url)return r.fulfill({contentType:'text/html',body:html()})
        return r.abort()
    })
    revision.rssOptions=[0]
    const goto=()=>p.goto('https://fixture.invalid'+fixture.url)
    const btn=name=>p.getByRole('button',{name,exact:true})
    const confirm=p.getByRole('checkbox').first(),rights=p.getByRole('checkbox').nth(1)
    const approve=btn('Setujui tanpa menerbitkan')
    const rss=p.locator('.rss-option')
    const crop=p.locator('.crop-plane')
    const ready=()=>p.locator('.photo-desk .quality,.photo-desk .warning').waitFor()
    const noOverflow=async()=>assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth))
    await goto()
    await btn('Coba lagi').click()
    await p.getByText('Memuat foto RSS…').waitFor()
    await rss.waitFor()
    await noOverflow()
    assert((await rss.boundingBox()).height>=44)
    await confirm.check()
    assert(await approve.isDisabled())
    assert(await btn('Minta revisi').isEnabled())
    await rights.check()
    assert(await approve.isEnabled())
    await rss.focus()
    await rss.press('Enter')
    await ready()
    assert(await crop.evaluate(el=>el===document.activeElement))
    assert(!await rights.isChecked())
    await p.locator('#zoom').press('End')
    const box=await crop.boundingBox()
    const x=box.x+box.width/2,y=box.y+box.height/2
    const before=await crop.locator('img').evaluate(el=>el.style.left)
    await p.mouse.move(x,y)
    await p.mouse.down()
    await p.mouse.move(x+22,y+6,{steps:4})
    await p.mouse.up()
    assert.notEqual(await crop.locator('img').evaluate(el=>el.style.left),before)
    await crop.press('ArrowRight')
    await btn('Reset posisi dan zoom').click()
    assert.equal(await p.locator('#zoom').inputValue(),'100')
    await p.locator('#zoom').press('End')
    await crop.press('ArrowLeft')
    await noOverflow()
    await btn('Slide 2').click()
    await rss.click()
    await ready()
    await btn('Hapus foto').click()
    await rss.click()
    await ready()
    await btn('Pindah lebih awal').click()
    await btn('Atur posisi foto').click()
    await ready()
    await btn('Hasil render').click()
    assert(await p.locator('.master').isVisible())
    await rss.click()
    await ready()
    await btn('Terapkan & render ulang').click()
    await p.waitForTimeout(200)
    assert.equal(posts[0].positions[2].zoom,300)
    assert.equal(posts[0].positions[2].x,525)
    assert.equal(posts[0].positions[1].zoom,100)
    assert.equal(posts[0].rss[1].hash,'b'.repeat(64))
    assert.equal(posts[0].rss[2].index,0)
    await btn('Batalkan edit').click()
    await rss.click()
    await btn('Pulihkan sampul').click()
    await confirm.check()
    await rights.check()
    await approve.click()
    await p.waitForTimeout(200)
    assert.equal(posts[1].rights,true)
    await rights.uncheck()
    await btn('Minta revisi').click()
    await p.waitForTimeout(200)
    assert.equal(posts[2].decision,'changes_requested')
    assert.equal(posts[2].rights,false)
    revision.rssOptions=[]
    await goto()
    await p.getByText('Tidak ada foto RSS untuk berita ini.').waitFor()
    await noOverflow()
    assert.deepEqual(errors,[])
    console.log(width,'PASS, console clean')
    await p.close()
}
;(async()=>{
    const browser=await require(process.cwd()+'/launch.cjs')()
    try{for(const width of [320,390,768,1366])await test(browser,width)}
    finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})
