import { request } from 'node:https'
import { once } from 'node:events'

const hostname = 'oauth-dev.guardianofnight.my.id'
const paths = ['instagram', 'threads', 'facebook', 'tiktok'].map(slug => '/oauth/' + slug + '/callback')
const cases = [
    ...paths.map(path => ['GET', path, 400]),
    ['GET', '/', 404],
    ['GET', '/login', 404],
    ['GET', paths[0] + '/', 404],
    ['HEAD', paths[1], 404],
]

async function verify(method, path, expected) {
    const req = request({
        hostname, path, method, agent: false, rejectUnauthorized: true,
        signal: AbortSignal.timeout(10000),
    })
    const pending = once(req, 'response')
    req.end()
    const [response] = await pending
    const { headers, socket, statusCode } = response
    const cert = socket.getPeerX509Certificate()
    const protocol = socket.getProtocol()
    console.log(method, path, statusCode, protocol, 'cert expiry', cert.validTo)
    if (!socket.authorized || !cert.checkHost(hostname) || !['TLSv1.2', 'TLSv1.3'].includes(protocol)) {
        throw new Error('TLS')
    }
    if (headers.server !== 'cloudflare' || !headers['cf-ray']) throw new Error('Cloudflare')
    if (statusCode !== expected) throw new Error('HTTP status')
    if (headers.location || headers['set-cookie'] || headers['x-powered-by']) throw new Error('Unexpected headers')
    if (expected === 400 && (headers['cache-control'] !== 'no-store' ||
        headers['referrer-policy'] !== 'no-referrer' || headers['x-content-type-options'] !== 'nosniff')) {
        throw new Error('Callback headers')
    }
    let body = ''
    for await (const chunk of response) {
        if (chunk.length + body.length > 64) throw new Error('Response size')
        body += chunk.toString()
    }
    if (expected === 400 ? body !== 'Invalid callback' : body !== '' && body !== 'Not found') {
        throw new Error('Unexpected body')
    }
}

console.log(new Date().toISOString(), hostname)
for (const [method, path, expected] of cases) {
    try {
        await verify(method, path, expected)
    } catch (error) {
        console.error('G0 failure', method, path, error.code || error.message)
        process.exitCode = 1
        break
    }
}
if (!process.exitCode) console.log('Passed', cases.length, 'public HTTPS checks')
