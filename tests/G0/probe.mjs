import assert from 'node:assert/strict'
import { execFileSync, spawn } from 'node:child_process'
import { createHash, randomBytes, X509Certificate } from 'node:crypto'
import { existsSync, mkdtempSync, readFileSync, rmdirSync, unlinkSync } from 'node:fs'
import { request } from 'node:https'
import { createServer } from 'node:net'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { setTimeout as delay } from 'node:timers/promises'
import { fileURLToPath } from 'node:url'
import { chromium } from 'playwright'

process.chdir(fileURLToPath(new URL('../../', import.meta.url)))
const ui = 'ui.newsroom.test'
const callback = 'callback.g0.test'
const home = 'https://' + ui
const origin = 'https://' + callback
const port = 19443
const kit = join(process.env.LOCALAPPDATA, 'envkit')
const runtime = join(kit, 'services/frankenphp', process.env.G0_FRANKEN_VERSION || '1.13.0', 'frankenphp.exe')
const openssl = join(process.env.ProgramFiles, 'Git/usr/bin/openssl.exe')
const folder = mkdtempSync(join(tmpdir(), 'newsroom-g0-'))
const cert = join(folder, 'cert.pem')
const key = join(folder, 'key.pem')
let ca, server, browser, phase = 'setup'

function probe(path, { host = callback, method = 'GET', trust = ca, authority = host } = {}) {
    return new Promise((resolve, reject) => {
        const req = request({
            hostname: '127.0.0.1', port, servername: host, ca: trust, rejectUnauthorized: true,
            method, path, headers: { Host: authority }, agent: false, timeout: 6000,
        }, res => {
            res.resume()
            resolve({ status: res.statusCode, headers: res.headers, tls: res.socket.authorized })
        })
        req.on('timeout', () => req.destroy(new Error('timeout')))
        req.on('error', reject)
        req.end()
    })
}

async function check() {
    await new Promise((resolve, reject) => {
        const socket = createServer()
        socket.once('error', reject)
        socket.listen(port, '127.0.0.1', () => socket.close(resolve))
    })
    execFileSync(openssl, ['req', '-newkey', 'rsa:2048', '-nodes', '-x509', '-days', '1',
        '-keyout', key, '-out', cert, '-subj', '/CN=' + ui, '-addext', 'subjectAltName=DNS:' + ui + ',DNS:' + callback,
    ], { windowsHide: true, stdio: 'ignore' })
    ca = readFileSync(cert)
    const spki = new X509Certificate(ca).publicKey.export({ type: 'spki', format: 'der' })
    const pin = createHash('sha256').update(spki).digest('base64')
    const env = {
        ...process.env, PHPRC: join(kit, 'conf/frankenphp/php.ini'),
        APP_ENV: 'testing', APP_DEBUG: 'false', APP_URL: home,
        G0_CERT: cert.replaceAll('\\', '/'), G0_KEY: key.replaceAll('\\', '/'),
        G0_RUN: randomBytes(16).toString('hex'), G0_SECRET: randomBytes(32).toString('hex'),
        SOCIAL_OAUTH_PUBLIC_BASE_URL: origin, SOCIAL_OAUTH_ALLOWED_CALLBACK_HOSTS: callback,
    }
    server = spawn(runtime, ['run', '--config', 'tests/G0/Caddyfile', '--adapter', 'caddyfile'],
        { env, windowsHide: true, stdio: 'ignore' })
    phase = 'FrankenPHP startup'
    let ready
    for (let i = 0; i < 40 && !ready; i++) {
        await delay(250)
        assert.equal(server.exitCode, null)
        ready = await probe('/runtime', { host: ui }).catch(() => null)
    }
    assert.equal(ready?.status, 200)
    assert.equal(ready.tls, true)
    assert.match(ready.headers['x-g0-runtime'], /^frankenphp 8\.5\.\d+$/)
    console.log('Local HTTPS', ready.headers['x-g0-runtime'])
    phase = 'TLS validation'
    await assert.rejects(probe('/', { trust: [] }), { code: 'DEPTH_ZERO_SELF_SIGNED_CERT' })
    await assert.rejects(probe('/', { host: 'unknown.test' }), { code: 'ERR_TLS_CERT_ALTNAME_INVALID' })
    const platforms = ['instagram', 'threads', 'facebook', 'tiktok']
    const path = slug => '/oauth/' + slug + '/callback'
    phase = 'callback isolation'
    for (const denied of ['/', '/login', '/team', '/robots.txt', '/.env', '/_debugbar', '/horizon', '/storage/private',
        '/storage/logs/laravel.log', '/internal/oauth/health', '/index.php', '/session/1', '/runtime', '/audit',
        '/oauth/facebook_page/callback', '/oauth/INSTAGRAM/callback', path('instagram') + '/', '/oauth/%74iktok/callback']) {
        assert.equal((await probe(denied)).status, 404)
    }
    const first = path('instagram')
    for (const method of ['POST', 'HEAD', 'PUT']) assert.equal((await probe(first, { method })).status, 404)
    for (const authority of ['unexpected.test', callback + ':443']) assert.equal((await probe(first, { authority })).status, 404)
    for (const slug of platforms) {
        for (const suffix of ['', '?state=' + 'a'.repeat(64) + '&code=fixture']) {
            const response = await probe(path(slug) + suffix)
            assert.equal(response.status, 400)
            assert.ok(response.tls && !response.headers.location && !response.headers['set-cookie'])
            assert.equal(response.headers['cache-control'], 'no-store')
            assert.equal(response.headers['referrer-policy'], 'no-referrer')
        }
    }
    console.log('TLS trust and SAN negatives, isolation, four empty and four invalid states passed')
    phase = 'browser start'
    browser = await chromium.launch({ channel: 'msedge', headless: true, args: [
        '--no-proxy-server', '--ignore-certificate-errors-spki-list=' + pin,
        '--host-resolver-rules=MAP ' + ui + ':443 127.0.0.1:' + port + ', MAP ' + callback + ':443 127.0.0.1:' + port,
    ] })
    const session = async actor => {
        const page = await browser.newPage()
        page.setDefaultTimeout(7000)
        const response = await page.goto(home + '/session/' + actor)
        assert.equal(response.status(), 200)
        const { csrf } = await response.json()
        const [cookie] = await page.context().cookies(home)
        assert.ok(cookie.secure && cookie.httpOnly && cookie.sameSite === 'Lax' && cookie.domain === ui)
        assert.equal((await page.context().cookies(origin)).length, 0)
        return { page, csrf }
    }
    const { page, csrf } = await session(1)
    assert.equal((await page.goto(home + '/done')).status(), 404)
    const start = async (slug, action = 'start', token = csrf) => page.evaluate(async ({ slug, action, token }) => {
        const response = await fetch('/' + action + '/' + slug, { method: 'POST', headers: { 'X-CSRF': token } })
        return response.ok ? (await response.json()).url : response.status
    }, { slug, action, token })
    assert.equal(await start('instagram', 'start', 'wrong'), 403)
    for (const slug of platforms) {
        phase = 'browser ' + slug
        const url = await start(slug)
        assert.ok(url.startsWith(origin + path(slug) + '?state='))
        const result = await page.goto(url)
        assert.equal(result.status(), 200)
        assert.equal(page.url(), home + '/done')
        assert.equal((await page.reload()).status(), 404)
        assert.equal((await probe(url.slice(origin.length))).status, 400)
    }
    phase = 'sanitized callback audit'
    const events = await (await page.goto(home + '/audit')).json()
    assert.deepEqual(events, ['instagram', 'facebook_page', 'threads', 'tiktok'].map(platform => ({ platform, status: 400 })))
    console.log('Edge cross-site flows x4, clean final URL, host-only cookies, CSRF, replay and audit fields passed')
    phase = 'binding and parallel callbacks'
    const target = (await start('threads')).slice(origin.length)
    assert.equal((await probe(target.replace('/threads/', '/facebook/'))).status, 400)
    for (const extra of ['&return_to=https://unexpected.test', '&state=duplicate', '&code=duplicate']) {
        assert.equal((await probe(target + extra)).status, 400)
    }
    const responses = await Promise.all([probe(target), probe(target)])
    assert.deepEqual(responses.map(r => r.status).sort(), [303, 400])
    const ticket = responses.find(r => r.status === 303).headers.location
    assert.ok(ticket.startsWith(home + '/return?ticket=') && !/code=|state=/.test(ticket))
    for (const actor of [1, 2]) {
        const other = await session(actor)
        assert.equal((await other.page.goto(ticket)).status(), 400)
        await other.page.close()
    }
    const modified = ticket.slice(0, -1) + (ticket.endsWith('a') ? 'b' : 'a')
    assert.equal((await page.goto(modified)).status(), 400)
    assert.equal((await page.goto(ticket)).status(), 200)
    assert.equal(page.url(), home + '/done')
    assert.equal((await page.goto(ticket)).status(), 400)
    phase = 'expiry and denial'
    const expired = (await start('facebook', 'expired')).slice(origin.length)
    assert.equal((await probe(expired)).status, 410)
    const cancelled = (await start('facebook')).slice(origin.length)
    assert.equal((await probe(cancelled.replace('code=fixture', 'error=access_denied'))).status, 400)
    assert.equal((await probe(cancelled)).status, 400)
    phase = 'rate limit'
    let status
    for (let i = 0; i < 21 && status !== 429; i++) status = (await probe(path('tiktok'))).status
    assert.equal(status, 429)
    console.log('Parallel callbacks 303/400, destination, actor, session, signature, TTL, cancel and 429 passed')
}

try {
    await check()
} catch (error) {
    console.error('G0 failed:', phase, error.code || error.name, error.stack?.match(/probe\.mjs:\d+/)?.[0] || '',
        typeof error.actual === 'number' ? error.actual : '')
    process.exitCode = 1
} finally {
    await browser?.close()
    if (server?.exitCode === null && server.pid) {
        const stopped = new Promise(resolve => server.once('exit', resolve))
        server.kill()
        await stopped
    }
    for (const file of [cert, key]) if (existsSync(file)) unlinkSync(file)
    rmdirSync(folder)
}
if (!process.exitCode) {
    await assert.rejects(probe('/'), { code: 'ECONNREFUSED' })
    console.log('Test listener closed')
}
