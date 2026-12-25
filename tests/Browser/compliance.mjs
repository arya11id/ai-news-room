import assert from 'node:assert/strict'
import { readdir, readFile, mkdir } from 'node:fs/promises'
import { spawn } from 'node:child_process'
import { join } from 'node:path'
import { setTimeout as delay } from 'node:timers/promises'
import { chromium, request } from 'playwright'
import AxeBuilder from '@axe-core/playwright'

const root = 'dist/compliance'
const paths = ['/', '/privacy', '/terms', '/data-deletion', '/contact']
const files = await readdir(root, { recursive: true })
for (const file of files) assert.match(file, /^(index\.html|privacy\.html|terms\.html|data-deletion\.html|contact\.html|404\.html|_headers|robots\.txt|sitemap\.xml|assets|assets[\\/][\w.-]+\.(css|woff2|txt))$/)
assert.match(await readFile(root + '/_headers', 'utf8'), /Content-Security-Policy/)
assert.match(await readFile(root + '/robots.txt', 'utf8'), /^User-agent: \*\n(Disallow|Allow): \/\n$/)
await mkdir('test-results', { recursive: true })
// Keep the browser suite separate from the preview used by Cloudflare Tunnel.
const baseURL = 'http://127.0.0.1:18948'
const config = await readFile('tools/compliance/Caddyfile', 'utf8')
assert.ok(config.includes(':18947'))
assert.equal(await fetch(baseURL).catch(() => null), null)
const exe = join(process.env.LOCALAPPDATA, 'envkit/services/frankenphp/1.13.0/frankenphp.exe')
const server = spawn(exe, ['run', '--config', '-', '--adapter', 'caddyfile'], { windowsHide: true })
server.stdin.end(config.replaceAll(':18947', ':18948'))
let browser
try {
    for (let i = 0; i < 60; i++) {
        assert.equal(server.exitCode, null)
        if ((await fetch(baseURL).catch(() => null))?.ok) break
        await delay(250)
    }
    const tunnel = await request.newContext({ baseURL, extraHTTPHeaders: { Host: 'newsroom.guardianofnight.my.id' } })
    try {
        for (const path of paths) {
            const response = await tunnel.get(path, { maxRedirects: 0 })
            assert.equal(response.status(), 200, path)
            const expected = await readFile(root + (path === '/' ? '/index' : path) + '.html')
            const body = await response.body()
            assert.ok(body.length && body.equals(expected), path + ' via tunnel received ' + body.length + ' bytes')
            assert.match(response.headers()['content-type'], /^text\/html/)
        }
        const unknown = await tunnel.get('/privacy', { headers: { Host: 'unlisted.invalid' } })
        assert.equal(unknown.status(), 421)
        console.log('Public Host served all five HTML files. Unknown Host rejected.')
    } finally {
        await tunnel.dispose()
    }
    for (const path of ['/login', '/.env', '/oauth/instagram/callback', '/social', '/api/social/accounts', '/index.php']) {
        assert.equal((await fetch(baseURL + path)).status, 404, path)
    }
    browser = await chromium.launch({ channel: 'msedge', headless: true })
    const context = await browser.newContext({ baseURL })
    const page = await context.newPage()
    const external = []
    await page.route('**/*', route => {
        if (new URL(route.request().url()).origin === baseURL) return route.continue()
        external.push(route.request().resourceType())
        return route.abort()
    })
    for (const path of paths) {
        assert.equal((await page.goto(path)).status(), 200)
        await page.keyboard.press('Tab')
        assert.equal(await page.evaluate(() => document.activeElement.getAttribute('href')), '#isi')
        await page.keyboard.press('Enter')
        await page.waitForURL(baseURL + path + '#isi')
        await page.goto(path)
        await page.evaluate(() => { document.activeElement.blur(); window.scrollTo(0, 0) })
        assert.equal(await page.locator('h1').count(), 1)
        assert.equal(await page.locator('script,form,iframe').count(), 0)
        assert.ok((await page.locator('link[rel=canonical]').getAttribute('href')).endsWith('.my.id' + path))
        const links = await page.locator('a').evaluateAll(nodes => nodes.map(a => a.getAttribute('href')))
        for (const dest of paths) assert.ok(links.includes(dest), dest)
        for (const href of links) assert.ok(paths.includes(href) || href.startsWith('mailto:') || (href.startsWith('#') && await page.locator(href).count() === 1), href)
        for (const width of [320, 375, 768, 1366]) {
            await page.setViewportSize({ width, height: 900 })
            await page.evaluate(() => document.fonts.ready)
            if (path === '/') {
                assert.equal(await page.locator('h1').evaluate(h => h.offsetHeight < parseFloat(getComputedStyle(h).lineHeight) * 1.5), true)
                assert.ok(await page.locator('main nav svg').first().evaluate(s => s.getBoundingClientRect().x > innerWidth * 0.8))
            }
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, path + width)
            assert.equal(await page.evaluate(() => [...document.links].some(a => a.offsetHeight < 44 || a.offsetWidth < 44)), false, path + width)
            if ([375, 1366].includes(width)) {
                const report = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze()
                assert.deepEqual(report.violations.map(v => v.id), [])
                await page.screenshot({ path: 'test-results/compliance-' + (path.slice(1) || 'home') + '-' + width + '.png', fullPage: true })
            }
        }
        console.log(path, 'OK')
    }
    await page.goto('/')
    for (const path of paths.slice(1)) {
        await page.locator('header a[href="' + path + '"]').click()
        await page.waitForURL(baseURL + path)
        await page.locator('main nav a').last().click()
        assert.ok(page.url().includes('#bagian-'))
        await page.locator('footer a').click()
        await page.waitForURL(baseURL + '/')
    }
    assert.deepEqual(external, [])
    assert.deepEqual(await page.context().cookies(), [])
} finally {
    await browser?.close()
    if (server.exitCode === null) server.kill()
}
