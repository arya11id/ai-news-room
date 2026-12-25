import { build } from 'vite'
import tailwindcss from '@tailwindcss/vite'
import { copyFile, mkdir, writeFile } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pages, contact, operator, ready } from './content.mjs'

const domain = 'https://newsroom.guardianofnight.my.id'
const out = resolve('dist/compliance')
if ((process.argv.includes('--release') || ready) && (!ready || !/^[\w.+-]+@[\w.-]+\.[a-z]{2,}$/i.test(contact) || !operator.trim() || JSON.stringify(pages).includes('perlu menetapkan'))) {
    throw new Error('Identitas, kontak dan kebijakan retensi harus dikonfirmasi sebelum rilis.')
}
const result = await build({
    configFile: false, envFile: false, publicDir: false, plugins: [tailwindcss()],
    build: { write: false, assetsInlineLimit: 0, rollupOptions: {
        input: resolve('tools/compliance/site.css'),
        output: { assetFileNames: 'assets/[name]-[hash][extname]' },
    } },
})
const assets = result.output.filter(a => a.type === 'asset')
const css = assets.find(a => a.fileName.endsWith('.css')).fileName
await mkdir(out + '/assets', { recursive: true })
for (const asset of assets) {
    if (!/^assets\/[\w.-]+\.(woff2|css)$/.test(asset.fileName)) throw Error('Unexpected build asset')
    await writeFile(out + '/' + asset.fileName, asset.source)
}
for (const [pkg, name] of [['@fontsource/anton', 'anton'], ['@fontsource-variable/dm-sans','dm-sans']]) {
    await copyFile('node_modules/' + pkg + '/LICENSE', out + '/assets/' + name + '-license.txt')
}
await copyFile('tools/compliance/_headers', out + '/_headers')
const esc = value => value.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;')
const mark = `<svg aria-hidden="true" class="w-8 text-mark" viewBox="0 0 32 32" fill="currentColor"><path d="M2 4h7v24H2zm11 0h6v24h-6zm10 0h7v15h-7zm0 19h7v5h-7z"/></svg>`
const links = Object.entries(pages)
const menu = links.slice(1)
const label = (path, p) => `<a href="${path}" class="font-semibold hover:text-mark" ${path===p?'aria-current="page"':''}>${pages[path].nav}</a>`
const home = `<main id="isi" tabindex="-1">
<section class="grid items-end gap-6 pt-12 pb-10 md:grid-cols-[1.35fr_1fr] md:py-20">
<h1 class="text-[clamp(2.6rem,14.5vw,7rem)] md:text-[min(8.7vw,7rem)]">AI Newsroom<span class="text-mark">.</span></h1>
<p class="max-w-md text-lg md:pb-2">Ruang kerja redaksi untuk mengelola koneksi Instagram, Threads, dan Halaman Facebook. Di sini Anda bisa memeriksa penggunaan data dan cara mencabut akses.</p>
</section>
<nav aria-label="Panduan pengguna" class="border-t-2 border-paper">
${menu.map(([path,page],i)=>`<a href="${path}" class="group grid w-full grid-cols-[2rem_1fr_auto] items-center gap-x-3 gap-y-2 border-b border-rule py-6 hover:no-underline md:grid-cols-[4rem_1fr_1fr_auto] md:py-8">
<span class="text-sm font-bold text-mark">0${i+1}</span><span class="text-2xl font-semibold tracking-tight group-hover:text-mark md:text-3xl">${page.title}</span>
<span class="col-start-2 row-start-2 text-muted md:col-auto md:row-auto">${page.hint}</span>
<svg aria-hidden="true" viewBox="0 0 24 24" class="col-start-3 row-start-1 size-6 text-mark md:col-start-4" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg></a>`).join('')}
</nav></main>`
function article(path, page) {
    return `<main id="isi" tabindex="-1" class="py-12 md:py-16">
    <h1>${page.title}<span class="text-mark">.</span></h1>
    <p class="mt-6 max-w-3xl text-xl">${page.intro}</p>
    <div class="mt-10 grid gap-10 border-t border-rule pt-8 md:grid-cols-[1fr_2.4fr]">
    <nav aria-label="Daftar isi" class="self-start md:sticky md:top-8">
    <p class="mb-3 font-bold text-paper">Di halaman ini</p>
    ${page.sections.map(([name],i)=>`<a class="flex gap-3 py-2 hover:text-mark" href="#bagian-${i+1}"><span class="text-mark text-sm">0${i+1}</span>${name}</a>`).join('')}</nav>
    <div class="min-w-0 max-w-[68ch]">
    ${page.sections.map(([name,...paras],i)=>`<section class="mb-9 scroll-mt-6 border-b border-rule pb-9" id="bagian-${i+1}"><h2 class="text-2xl font-bold">${name}</h2>
    ${paras.map(p=>`<p class="mt-3 text-lg">${esc(p)}</p>`).join('')}</section>`).join('')}
    ${contact && ['/contact','/data-deletion'].includes(path) ? `<!--email_off--><a class="max-w-full break-all text-lg font-bold text-mark underline" href="mailto:${esc(contact)}?subject=${encodeURIComponent(page.title+' AI Newsroom')}">${esc(contact)}</a><!--/email_off-->` : ''}
    <div class="mt-3"><a class="text-mark underline" href="${page.next}">${pages[page.next].title}</a></div>
    </div></div></main>`
}
for (const [path,p] of [...links, ['/404',{title:'Halaman tidak ditemukan',hint:'Periksa kembali alamat yang Anda buka.'}]]) {
    const notFound = path === '/404'
    const html = `<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>${p.title} | AI Newsroom</title><meta name="description" content="${esc(p.hint)}">
${!ready || notFound ? '<meta name="robots" content="noindex">':''}
${notFound?'':`<link rel="canonical" href="${domain+path}">`}
<link rel="stylesheet" href="/${css}"></head>
<body class="mx-auto flex min-h-dvh max-w-7xl flex-col px-5 sm:px-10 lg:px-16">
<a class="skip sr-only focus:not-sr-only focus:p-3" href="#isi">Langsung ke isi</a>
<header class="flex flex-wrap items-center justify-between gap-x-8 gap-y-2 border-b border-rule py-5">
<a class="gap-3 font-display text-2xl uppercase" href="/">${mark}AI Newsroom</a>
<nav aria-label="Utama" class="flex flex-wrap gap-x-5 text-sm md:gap-x-8 md:text-base">${menu.map(([to])=>label(to,path)).join('')}</nav></header>
${ready?'':'<p class="border-b border-rule py-3 text-sm text-mark">Pratinjau internal · Menunggu konfirmasi pengelola</p>'}
${notFound?'<main id="isi" class="py-16"><h1>Halaman tidak ditemukan</h1><a class="mt-8 text-mark underline" href="/">Kembali ke beranda</a></main>':path==='/'?home:article(path,p)}
<footer class="mt-auto flex flex-wrap justify-between gap-x-6 border-t border-rule py-6 text-sm text-muted">
<span class="flex min-h-11 items-center">© 2026 ${esc(operator)}</span><a href="/">Beranda</a></footer></body></html>`
    await writeFile(out + (path==='/'?'/index':path) + '.html',html)
}
await writeFile(out+'/robots.txt',ready?'User-agent: *\nAllow: /\n':'User-agent: *\nDisallow: /\n')
console.log(ready?'Release candidate':'Internal preview only')
