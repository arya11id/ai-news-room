import { chromium } from 'playwright'
import AxeBuilder from '@axe-core/playwright'
import assert from 'node:assert/strict'
import { randomUUID } from 'node:crypto'
import { mkdir } from 'node:fs/promises'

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
    page.setDefaultTimeout(12000)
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
        await page.getByText('Gambar privat').waitFor()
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
        assert.equal(await accept.getByRole('link', {name:'Tim & Akses'}).count(), 0)
        await accept.getByText('Keluar').click()
        await accept.locator('#email').waitFor()
        await accept.goto('/access')
        await accept.getByText('Kembali ke halaman masuk').click()
        await accept.locator('#email').waitFor()
        await guest.close()
        await page.getByRole('link', {name:'Ruang Redaksi'}).click()
        await page.getByText('Gambar privat').waitFor()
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
