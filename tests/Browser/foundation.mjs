import { chromium } from 'playwright'
import AxeBuilder from '@axe-core/playwright'
import assert from 'node:assert/strict'
import { randomUUID } from 'node:crypto'
import { mkdir } from 'node:fs/promises'
import { execFileSync } from 'node:child_process'

const baseURL = 'http://127.0.0.1:18943'
const password = process.env.G1_TEST_PASSWORD
assert.ok(password && process.env.APP_ENV === 'testing' && process.env.DB_DATABASE === 'ai_newsroom_g1_test')
await mkdir('test-results', { recursive: true })
const browser = await chromium.launch({ channel: process.env.G1_CHROME_CHANNEL || 'msedge', headless: true })
const errors = []
const violations = new Set()

async function verify(page, label) {
    await page.evaluate(() => document.fonts.ready)
    const layout = await page.evaluate(() => ({
        overflow: document.documentElement.scrollWidth > innerWidth,
        headings: document.querySelectorAll('h1').length,
        small: Array.from(document.querySelectorAll('button, a[href], input, select')).filter(node =>
            node.offsetWidth < 44 || node.offsetHeight < 44).map(node => node.tagName),
    }))
    assert.deepEqual(layout, { overflow: false, headings: 1, small: [] }, label + ' layout')
    const report = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze()
    for (const violation of report.violations) {
        violations.add(label + ' ' + violation.id + ' ' + violation.nodes.map(node => node.target.join(' ')).join(','))
    }
    await page.screenshot({ path: 'test-results/' + label + '.png', fullPage: true })
    console.log(label + ' layout and controls checked')
}
async function visit(context, path) {
    const page = await context.newPage()
    page.setDefaultTimeout(30000)
    page.on('pageerror', error => errors.push(error.name + ' ' + error.message.slice(0, 70)))
    page.on('console', msg => { if (msg.type() === 'error') errors.push(msg.text().slice(0, 70)) })
    page.on('response', response => { if (response.status() >= 400) console.log('HTTP', response.status(), new URL(response.url()).pathname) })
    await page.goto(path)
    await page.locator('h1').waitFor()
    return page
}
async function login(page, email, pass) {
    await page.locator('#email').fill(email)
    await page.locator('#password').fill(pass)
    await page.locator('#password').press('Enter')
}
async function issue(page, button) {
    await button.click()
    const field = page.getByLabel('Tautan privat')
    await field.waitFor()
    const link = await field.inputValue()
    assert.ok(link.startsWith(baseURL + '/access#'))
    await field.focus()
    await page.getByText('Sembunyikan tautan').click()
    return link
}
try {
    for (const width of [1366, 375]) {
        const context = await browser.newContext({ baseURL, viewport: { width, height: 900 }, locale: 'id-ID', reducedMotion: 'reduce' })
        const page = await visit(context, '/')
        await verify(page, 'login-' + width)
        await page.keyboard.press('Tab')
        assert.equal(await page.evaluate(() => document.activeElement.id), 'email')
        assert.ok(await page.evaluate(() => getComputedStyle(document.activeElement).outlineStyle !== 'none'))
        await page.getByText('Masuk ke redaksi').click()
        assert.equal(await page.locator('#email:invalid').count(), 1)
        await login(page, 'admin@example.test', 'bad-credential')
        await page.getByRole('alert').waitFor()
        await login(page, 'admin@example.test', password)
        await page.getByRole('heading', { name: 'Gambar privat', exact: true }).waitFor()
        if (process.env.SOCIAL_BROWSER_ONLY === '1') {
            const bell = page.getByRole('link', {name: /Notifikasi,/})
            await bell.click()
            await page.getByText('Belum ada riwayat peringatan akses akun sosial.').waitFor()
            await verify(page, 'notifications-empty-' + width)
            await page.route('**/notifications', async route => {
                const response = await route.fetch()
                const data = await response.json()
                data.props.unread = 1
                data.props.through = 1
                data.props.items = [{id:1, account:2, platform:'threads', username:'fixture_threads', kind:'grant',
                    created_at:'2026-12-21T12:00:00Z', read_at:null, resolved_at:null}]
                await route.fulfill({response, json:data})
            })
            await bell.click()
            await page.getByText('Otorisasi segera berakhir').waitFor()
            await page.getByRole('link', {name:'Notifikasi, 1 belum dibaca'}).waitFor()
            await verify(page, 'notifications-active-' + width)
            await page.route('**/social', async route => {
                const response = await route.fetch()
                const data = await response.json()
                data.flash = { verified: 'Identitas dan izin akun terverifikasi.' }
                data.props.providers = { instagram: { configured: true, direct: true }, threads: { configured: true }, facebook_page: { configured: true } }
                data.props.pageChoices = ['41','42'].map(id => ({id,username:'Halaman '+id,tasks:['CREATE_CONTENT','ANALYZE']}))
                data.props.accounts = ['instagram', 'threads','facebook_page'].map((platform, index) => ({
                    id: index + 1, platform, username: 'fixture_' + platform, status: 'connected_limited',
                    verified: '2026-12-21T06:00:00Z', expires: [null, '2026-12-28T06:00:00Z', '2027-02-19T06:00:00Z'][index], refreshable: index === 1,
                    tokenStatus: ['no_expiry','expiring','stored'][index],
                    abilities: {profile: true, insights: index === 2, publishPermission: index === 2},
                    publication: index === 2 ? 'unverified' : 'permission_missing',
                    tasks: index === 2 ? ['CREATE_CONTENT','ANALYZE'] : [],
                    grantExpires: index === 1 ? '2026-12-30T06:00:00Z' : null,
                    authorizationSoon: index === 1, previousLogin: false,
                    accessNotice: index === 1 ? 'grant' : null,
                }))
                data.props.accounts.unshift({...data.props.accounts[0], id: 4, username:'legacy_account', previousLogin:true})
                await route.fulfill({ response, json: data })
            })
            await page.getByRole('link', { name: 'Akun Sosial', exact: true }).click()
            await page.getByText('Instagram @fixture_instagram').waitFor()
            await page.getByText('Masuk langsung dengan akun Instagram', { exact: false }).waitFor()
            await page.getByRole('button', { name: 'Hubungkan Instagram', exact: true }).waitFor()
            await page.getByText('Threads @fixture_threads').waitFor()
            await page.getByText(/Pembaruan token tidak memperpanjang/).waitFor()
            await page.getByRole('button', { name: 'Lihat peringatan' }).click()
            assert.equal(await page.getByText('Instagram @fixture_instagram').count(), 0)
            await page.getByRole('button', { name: 'Tampilkan semua akun' }).click()
            await page.getByText('Segera kedaluwarsa', {exact:true}).waitFor()
            await page.getByText('Tanpa tanggal kedaluwarsa').waitFor()
            assert.equal(await page.getByText('Publikasi belum siap').count(),3)
            const previous = page.getByRole('listitem').filter({hasText:'legacy_account'})
            assert.equal(await previous.getByRole('button').count(),0)
            assert.equal(await page.getByText('Koneksi lama',{exact:true}).count(),1)
            const tasks = page.getByText('Tugas Halaman (2)')
            await tasks.press('Enter')
            await page.getByText('Membuat konten',{exact:true}).waitFor()
            const dismiss = page.getByRole('button', { name: 'Tutup notifikasi' })
            await dismiss.focus()
            const toast = page.getByRole('status').filter({ hasText: 'Identitas dan izin akun terverifikasi.' })
            await toast.waitFor()
            for (const w of width === 1366 ? [1366, 1024, 768, 320] : [375]) {
                await page.setViewportSize({ width: w, height: 850 })
                await verify(page, 'social-connected-' + w)
            }
            if (width === 1366) await dismiss.press('Enter')
            else {
                await page.mouse.move(0, 0)
                await dismiss.blur()
            }
            await toast.waitFor({ state: 'hidden', timeout: 8000 })
            await tasks.press('Enter')
            await page.getByText('Membuat konten',{exact:true}).waitFor({state:'hidden'})
            await page.getByText('Facebook · fixture_facebook_page').waitFor()
            assert.ok(await page.getByRole('button', {name:'Simpan Halaman (0)'}).isDisabled())
            for (const id of ['41','42']) await page.getByRole('checkbox',{name:new RegExp('Halaman '+id)}).check()
            assert.ok(await page.getByRole('button', {name:'Simpan Halaman (2)'}).isEnabled())
            await page.getByLabel('Cari nama pengguna').fill('missing_fixture')
            await page.getByText('Tidak ada akun yang cocok.').waitFor()
            await page.getByLabel('Cari nama pengguna').fill('fixture_instagram')
            assert.equal(await page.getByText('Threads @fixture_threads').count(), 0)
            await page.getByRole('button', { name: 'Putuskan', exact: true }).click()
            await page.getByRole('button', { name: 'Batal', exact: true }).click()
            await context.close()
            continue
        }
        if (width === 1366) {
            for (const w of [320, 768, 1024]) {
                await page.setViewportSize({width:w, height:850})
                await verify(page, 'workspace-' + w)
            }
            await page.setViewportSize({width, height:900})
        }
        await verify(page, 'dashboard-' + width)
        const png = await page.locator('h1').screenshot()
        await page.locator('#image').setInputFiles({ name: 'fixture.png', mimeType: 'image/png', buffer: png })
        await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && r.url().endsWith('/media')), page.getByText('Unggah gambar').click()])
        await page.getByText('Gambar tersimpan', { exact: false }).waitFor()
        const [download] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: /Unduh gambar/ }).first().click()])
        assert.ok(download.suggestedFilename().endsWith('.png'))
        const bytes = []
        for await (const part of await download.createReadStream()) bytes.push(part)
        assert.ok(Buffer.concat(bytes).equals(png))
        const panel = page.getByRole('region', { name: 'Cadangan', exact: true })
        const button = name => panel.getByRole('button', { name, exact: true })
        if (width === 1366) {
            await page.route('**/backups', route => route.fulfill({ status: 200, body: 'invalid' }), { times: 1 })
            await page.reload()
            await button('Periksa kembali').waitFor()
            await page.route('**/backups', route => route.fulfill({ json: { state: 'idle', time: null, archives: [] } }), { times: 1 })
            await button('Periksa kembali').click()
            await panel.getByText(/Belum ada arsip/).waitFor()
            await page.reload()
            await button('Buat cadangan').waitFor()
            console.log('Backup retry and empty state OK')
        }
        await button('Atur jadwal').click()
        await button('Batal').click()
        await button('Atur jadwal').focus()
        await page.keyboard.press('Enter')
        const time = page.locator('#backup-time')
        await button('Simpan jadwal').click()
        assert.equal(await page.locator('#backup-time:invalid').count(), 1)
        await time.fill('02:30')
        await verify(page, 'schedule-' + width)
        await button('Simpan jadwal').click()
        await panel.getByText('02:30 WIB', { exact: true }).waitFor()
        await button('Ubah jadwal').click()
        await button('Nonaktifkan jadwal').click()
        await button('Atur jadwal').waitFor()
        await button('Buat cadangan').click()
        await panel.getByText(/Menunggu worker/).waitFor()
        assert.ok(await button('Cadangan dalam proses').isDisabled())
        execFileSync(process.env.G1_WORKER_PHP, [...JSON.parse(process.env.G1_WORKER_ARGS), 'artisan', 'queue:work', 'redis', '--queue=default', '--once', '--tries=1'], { windowsHide: true, timeout: 120000, stdio: 'ignore' })
        await panel.getByText('Cadangan berhasil dibuat').waitFor({ timeout: 30000 })
        assert.ok(await panel.locator('time').count() > 0)
        await verify(page, 'backup-' + width)
        console.log(width + ': encrypted backup and daily schedule OK')
        await page.getByRole('link', {name:'Akun Sosial', exact:true}).click()
        await page.getByText('Belum ada akun sosial yang terhubung.').waitFor()
        await page.getByText('Konfigurasi Meta belum lengkap.', {exact:false}).waitFor()
        await verify(page, 'social-empty-' + width)
        if (width === 1366) {
            for (const w of [320,768,1024]) {
                await page.setViewportSize({width:w,height:850})
                await verify(page, 'social-empty-' + w)
            }
            await page.setViewportSize({width,height:900})
        }
        await page.getByRole('link', {name:'Status Sistem'}).click()
        await page.getByRole('heading', {name:'Layanan redaksi'}).waitFor()
        await verify(page, 'system-' + width)
        if (width === 1366) {
            for (const w of [320,768,1024]) {
                await page.setViewportSize({width:w, height:850})
                await verify(page, 'system-' + w)
            }
            await page.setViewportSize({width, height:900})
        }
        await page.route('**/system/status', route => route.fulfill({status:200,body:'invalid'}), {times:1})
        const refresh = page.getByRole('button', {name:'Periksa ulang'})
        await refresh.click()
        const warning = page.getByRole('alert').filter({hasText:'Pembaruan gagal'})
        await warning.waitFor()
        await refresh.focus()
        await page.keyboard.press('Enter')
        await warning.waitFor({state:'hidden'})
        if (width === 1366) await page.waitForResponse(r => r.url().endsWith('/system/status') && r.ok(), {timeout:45000})
        console.log(width + ': system health and retry OK')
        await page.getByRole('link', {name:'Tim & Akses'}).click()
        const viewer = page.getByRole('listitem').filter({ hasText: 'viewer@example.test' })
        await viewer.waitFor()
        await verify(page, 'team-' + width)
        const before = await viewer.locator('select').inputValue()
        const next = before === 'Viewer' ? 'Social Media' : 'Viewer'
        await viewer.locator('select').selectOption(next)
        await viewer.getByRole('button', {name:/Simpan peran/}).click()
        await page.getByText('Akses diperbarui', {exact:false}).waitFor()
        assert.equal(await viewer.locator('select').inputValue(), next)
        await viewer.getByRole('button', {name:/Nonaktifkan/}).click()
        await viewer.getByRole('button', {name:/^Aktifkan/}).click()
        await viewer.getByRole('button', {name:/Nonaktifkan/}).waitFor()
        const email = randomUUID() + '@example.test'
        await page.locator('#invite-email').fill(email)
        await page.locator('#invite-role').selectOption('Viewer')
        const link = await issue(page, page.getByText('Buat undangan'))
        const guest = await browser.newContext({ baseURL, viewport: { width, height:900 } })
        const accept = await visit(guest, link)
        await accept.locator('#name').fill('Fixture Undangan')
        await verify(accept, 'invitation-' + width)
        await accept.locator('#password').fill(password)
        await accept.getByText('Simpan kata sandi').click()
        await accept.locator('#email').waitFor()
        await page.reload()
        const joined = page.getByRole('listitem').filter({hasText:email})
        const reset = await issue(page, joined.getByRole('button', {name:/Reset kata sandi/}))
        await accept.goto(reset)
        await accept.locator('#password').fill(password + 'x')
        await accept.getByText('Simpan kata sandi').click()
        await accept.locator('#email').waitFor()
        await login(accept, email, password + 'x')
        await accept.getByText('Akses baca').waitFor()
        assert.equal(await accept.getByRole('region', { name: 'Cadangan' }).count(), 0)
        assert.equal(await accept.getByRole('link', {name:'Tim & Akses'}).count(), 0)
        assert.equal(await accept.getByRole('link', {name:'Status Sistem'}).count(), 0)
        await accept.getByText('Keluar').click()
        await accept.locator('#email').waitFor()
        await accept.goto('/access')
        await accept.getByText('Kembali ke halaman masuk').click()
        await accept.locator('#email').waitFor()
        await guest.close()
        await page.getByRole('link', {name:'Ruang Redaksi'}).click()
        await page.getByRole('heading', { name: 'Gambar privat', exact: true }).waitFor()
        await page.getByText('Keluar').click()
        await page.locator('#email').waitFor()
        await context.close()
        console.log(width + ': password validation, login, private upload/download, role, status, invitation, reset, viewer, navigation, logout OK')
    }
    assert.deepEqual([...violations], [])
    assert.deepEqual(errors, [])
    console.log('No axe violations or browser errors detected')
} catch (error) {
    console.log('Browser errors:', errors, 'Accessibility:', [...violations])
    for (const context of browser.contexts()) {
        for (const page of context.pages()) {
            console.log('last path', new URL(page.url()).pathname, 'status', await page.locator('[role=status]').allTextContents().then(rows => rows.map(s => s.slice(0,60))), 'alerts', (await page.locator('[role=alert]').allTextContents()).map(s => s.slice(0,100)), 'downloads', await page.locator('a[download],a[href^="/media/"]').count())
        }
    }
    throw error
} finally {
    await browser.close()
}
