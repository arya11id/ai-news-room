import assert from 'node:assert/strict'
import { request } from 'node:http'

const host = 'oauth-dev.guardianofnight.my.id'
const paths = ['instagram', 'threads', 'facebook', 'tiktok'].map(slug => '/oauth/' + slug + '/callback')
let checks = 0

async function verify(path, expected, method = 'GET', headers = {}) {
    const response = await new Promise((resolve, reject) => {
        const req = request({
            hostname: '127.0.0.1', port: 18081, path, method, agent: false,
            timeout: 3000, headers: { Host: host, ...headers },
        }, resolve)
        req.on('timeout', () => req.destroy(new Error('Listener timed out')))
        req.on('error', reject)
        req.end()
    })
    const label = method + ' ' + path.split('?')[0]
    assert.equal(response.statusCode, expected, label)
    assert.equal(response.headers['cache-control'], 'no-store', label)
    assert.equal(response.headers['referrer-policy'], 'no-referrer', label)
    assert.equal(response.headers['x-content-type-options'], 'nosniff', label)
    for (const field of ['location', 'set-cookie', 'x-powered-by', 'access-control-allow-origin']) {
        assert.ok(!(field in response.headers), label)
    }
    let body = ''
    for await (const chunk of response) body += chunk
    const message = expected === 400 ? 'Invalid callback' : 'Not found'
    assert.ok(body === (method === 'HEAD' ? '' : message), label + ' unexpected body')
    checks++
}

for (const path of paths) {
    await verify(path, 400)
    await verify(path + '?state=synthetic&code=fixture', 400, 'GET', { 'X-Forwarded-Proto': 'https' })
    for (const method of ['HEAD', 'POST', 'OPTIONS', 'PUT', 'DELETE']) await verify(path, 404, method)
    await verify(path + '/', 404)
}

for (const path of ['/', '/up', '/login', '/team', '/.env', '/index.php', '/robots.txt', '/storage/logs/laravel.log',
    '/internal/oauth/health', '/session/1', '/runtime', '/oauth/facebook_page/callback', '/oauth/%74iktok/callback',
    '/oauth/INSTAGRAM/callback', '/oauth//instagram/callback', '/other/../oauth/instagram/callback']) {
    await verify(path, 404)
}
for (const authority of ['127.0.0.1:18081', 'localhost', 'unknown.test', host + ':443', host + '.invalid']) {
    await verify(paths[0], 404, 'GET', { Host: authority, 'X-Forwarded-Host': host })
}
await verify(paths[0], 404, 'GET', { 'X-Forwarded-Proto': 'http' })
console.log('G0 listener passed', checks, 'checks on 127.0.0.1:18081')
