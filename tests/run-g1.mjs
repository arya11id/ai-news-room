import assert from 'node:assert/strict'
import { execFileSync, spawn } from 'node:child_process'
import { randomBytes } from 'node:crypto'
import { existsSync } from 'node:fs'
import { createServer } from 'node:net'
import { join } from 'node:path'
import { setTimeout as delay } from 'node:timers/promises'
import { fileURLToPath } from 'node:url'

process.chdir(fileURLToPath(new URL('../', import.meta.url)))
const kit = join(process.env.LOCALAPPDATA, 'envkit')
const php = join(kit, 'services/php', process.env.G1_PHP_VERSION || '8.5.13', 'php.exe')
const runtime = join(kit, 'services/frankenphp', process.env.G1_FRANKEN_VERSION || '1.13.0', 'frankenphp.exe')
const env = {
    ...process.env,
    APP_ENV: 'testing',
    META_INSTAGRAM_ENABLED: 'false',
    INSTAGRAM_ENABLED: 'false',
    THREADS_ENABLED: 'false',
    META_FACEBOOK_ENABLED: 'false',
    APP_DEBUG: 'false',
    APP_ROUTES_CACHE: join(process.cwd(), 'bootstrap/cache/g1-no-routes.php'),
    APP_CONFIG_CACHE: join(process.cwd(), 'bootstrap/cache/g1-no-cache.php'),
    APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
    APP_URL: 'http://127.0.0.1:18943',
    DB_CONNECTION: 'pgsql',
    DB_DATABASE: 'ai_newsroom_g1_test',
    REDIS_CLIENT: 'predis',
    REDIS_PREFIX: 'newsroom_g1_tests_',
    REDIS_QUEUE: 'g1-probe',
    CACHE_PREFIX: 'newsroom_g1_cache_',
    CACHE_STORE: 'redis',
    QUEUE_CONNECTION: 'redis',
    SESSION_DRIVER: 'database',
    SESSION_SECURE_COOKIE: 'false',
    SESSION_COOKIE: 'newsroom_g1_browser',
    INERTIA_SSR_ENABLED: 'false',
}
const options = { env, windowsHide: true, stdio: 'inherit' }
const phpArgs = ['-c', join(kit, 'conf/php/php.ini')]
const modules = execFileSync(php, [...phpArgs, '-m'], { env, windowsHide: true, encoding: 'utf8' })
if (!modules.split(/\r?\n/).includes('pdo_pgsql')) phpArgs.push('-d', 'extension=pdo_pgsql')
const run = (...args) => execFileSync(php, [...phpArgs, ...args], options)

run('tests/Support/guard.php')
if (process.argv.includes('--brand-drill')) {
    run('tools/windows/restore-drill.php', 'test-drill')
    process.exit(0)
}
if (process.argv.includes('--social')) {
    run('vendor/bin/phpunit', '--colors=never', '--filter', 'InstagramTest|ThreadsTest|FacebookPagesTest|SocialStatusTest|OAuthStateTest|MockProviderTest')
    process.exit(0)
}
if (process.argv.includes('--integration-browser')) {
    env.INTEGRATION_BROWSER_ONLY = '1'
} else if (process.argv.includes('--brand-browser')) {
    env.BRAND_BROWSER_ONLY = '1'
} else if (process.argv.includes('--social-browser')) {
    env.SOCIAL_BROWSER_ONLY = '1'
} else {
    run('vendor/bin/phpunit', '--colors=never')
    run('tests/Support/redis.php')
    run('artisan', 'schedule:run')
    run('artisan', 'queue:failed')
}

if (process.argv.includes('--browser') || process.argv.includes('--social-browser') || env.BRAND_BROWSER_ONLY || env.INTEGRATION_BROWSER_ONLY) {
    assert.ok(!existsSync('public/hot') && existsSync('public/build/manifest.json'), 'Run npm run build with Vite dev server stopped')
    assert.ok(existsSync(runtime), 'Missing EnvKit FrankenPHP binary')
    await new Promise((resolve, reject) => {
        const port = createServer()
        port.once('error', reject)
        port.listen(18943, '127.0.0.1', () => port.close(resolve))
    })
    env.REDIS_PREFIX = 'newsroom_g1_browser_' + randomBytes(16).toString('hex') + '_'
    env.G1_TEST_PASSWORD = randomBytes(20).toString('hex')
    env.G1_WORKER_PHP = php
    env.G1_WORKER_ARGS = JSON.stringify(phpArgs)
    run('artisan', 'db:seed', '--no-interaction')
    run('tests/Support/browser-users.php')

    const server = spawn(runtime, ['run', '--config', 'tests/Support/Caddyfile', '--adapter', 'caddyfile'], {
        env: { ...env, PHPRC: join(kit, 'conf/frankenphp/php.ini') },
        windowsHide: true, stdio: 'ignore',
    })
    const stop = () => { if (server.exitCode === null && !server.killed) server.kill() }
    process.once('exit', stop)
    try {
        let info
        for (let i = 0; i < 30 && !info; i++) {
            await delay(250)
            assert.equal(server.exitCode, null, 'Test server stopped')
            const response = await fetch(env.APP_URL + '/runtime.php', { signal: AbortSignal.timeout(3000) }).catch(() => null)
            if (response?.ok) info = await response.json()
        }
        assert.equal(info?.sapi, 'frankenphp')
        assert.match(info.php, /^8\.5\./)
        assert.ok(info.extensions.includes('pdo_pgsql'))
        console.log('FrankenPHP', info.php, info.extensions.join(', '))
        execFileSync(process.execPath, ['tests/Browser/foundation.mjs'], options)
    } finally {
        stop()
    }
}
