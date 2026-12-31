const assert = require('node:assert/strict')
const { execFileSync } = require('node:child_process')
const { once } = require('node:events')
const { mkdtempSync, readFileSync, rmSync } = require('node:fs')
const { createServer } = require('node:https')
const { tmpdir } = require('node:os')
const path = require('node:path')
const { withBrowserHost, logIn, saveDraft, run } = require('./support/browser-host.cjs')

async function withWidget (callback) {
  // Serve a real HTTPS fixture: Chromium can load a sandboxed srcdoc frame in a separate process.
  const directory = mkdtempSync(path.join(tmpdir(), 'wcms-widget-'))
  const key = path.join(directory, 'key.pem')
  const cert = path.join(directory, 'cert.pem')
  let server
  try {
    execFileSync('openssl', [
      'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '1',
      '-subj', '/CN=127.0.0.1', '-addext', 'subjectAltName=IP:127.0.0.1',
      '-keyout', key, '-out', cert
    ], { stdio: 'ignore' })
    server = createServer({ key: readFileSync(key), cert: readFileSync(cert) }, (request, response) => {
      if (request.url !== '/embed.js') {
        response.writeHead(404).end()
        return
      }
      response.writeHead(200, { 'Content-Type': 'application/javascript' })
      response.end('document.documentElement.dataset.widget = "ready"')
    })
    server.listen(0, '127.0.0.1')
    await once(server, 'listening')
    await callback(`https://127.0.0.1:${server.address().port}/embed.js`)
  } finally {
    if (server?.listening) await new Promise(resolve => server.close(resolve))
    rmSync(directory, { recursive: true, force: true })
  }
}

run(() => withWidget(source => withBrowserHost(
  {
    name: 'embed-block',
    fixtures: path.join(__dirname, 'support/embed-browser-fixtures.php'),
    fixtureArgs: [source],
    chromeArgs: [`--ip-address-space-overrides=${new URL(source).host}=public`]
  },
  async ({ browser, base, credentials, fixtures: { pageId, widgetHtml } }) => {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
    page.setDefaultTimeout(8000)
    await page.route('https://player.example/**', route => route.fulfill({ body: 'Player' }))
    await logIn(page, base, credentials)
    const pagePath = `/admin/pages/${pageId}`
    const editUrl = `${base}${pagePath}/edit`
    await page.goto(editUrl)

    const input = page.locator('textarea[name*="[embed_code]"]:visible')
    await input.waitFor()
    assert.match(await input.inputValue(), /English player/)
    const switchLanguage = page.locator('.input:has(textarea[name*="[embed_code]"]):visible .input__lang')
    await switchLanguage.click()
    assert.match(await input.inputValue(), /Vietnamese player/)
    await switchLanguage.click()
    const original = await input.inputValue()

    const settings = page.locator('details').filter({ has: page.locator('[role=tab]').getByText('Spacing', { exact: true }) })
    await settings.locator('summary').click()
    await settings.getByRole('tab', { name: 'Spacing' }).click()
    assert.equal(await settings.getByRole('tabpanel', { name: 'Spacing' }).getByRole('heading', { name: 'Padding' }).isVisible(), true)
    await settings.getByRole('tab', { name: 'Advanced' }).click()
    assert.equal(await settings.locator('input[name*="[embed_anchor]"]').inputValue(), 'browser-embed')
    assert.equal(await settings.locator('input[name*="[embed_html_classes]"]').inputValue(), 'feature')

    await input.fill('<iframe src="/not-an-embed"></iframe>')
    assert.equal((await saveDraft(page, pagePath)).status(), 422)
    await page.getByText('Paste one valid iframe or an approved provider script snippet.', { exact: true }).waitFor()
    await input.fill(original.replace('English player', 'Updated player'))
    assert((await saveDraft(page, pagePath)).ok())
    await page.goto(editUrl)
    assert.match(await input.inputValue(), /Updated player/)

    await page.getByRole('link', { name: /Preview changes/ }).click()
    const wrapper = page.frameLocator('.previewer iframe').locator('#browser-embed')
    const player = wrapper.locator('iframe')
    await player.waitFor()
    assert.match(await wrapper.getAttribute('class'), /pt-4/)
    assert.equal(await player.getAttribute('title'), 'Updated player')
    const inner = wrapper.locator(':scope > div')
    const [blockRect, playerRect] = await Promise.all([inner.boundingBox(), player.boundingBox()])
    assert(blockRect.width > playerRect.width)
    assert(Math.abs(blockRect.x + blockRect.width - playerRect.x - playerRect.width) < 2)
    await wrapper.evaluate(element => { element.style.width = '200px' })
    assert((await player.boundingBox()).width <= (await inner.boundingBox()).width)

    const isolated = await browser.newPage({ ignoreHTTPSErrors: true })
    isolated.setDefaultTimeout(8000)
    const messages = []
    isolated.on('console', message => messages.push(message.text()))
    await isolated.route(`${base}/widget-fixture`, route => route.fulfill({ contentType: 'text/html', body: widgetHtml }))
    await isolated.goto(`${base}/widget-fixture`)
    await isolated.locator('iframe').scrollIntoViewIfNeeded()
    try {
      await isolated.frameLocator('iframe').locator('html[data-widget="ready"]').waitFor({ state: 'attached' })
    } catch (error) {
      const frames = await Promise.all(isolated.frames().map(async frame => [frame.url(), await frame.content()]))
      throw new Error(JSON.stringify({ messages, frames }), { cause: error })
    }
    assert.equal(await isolated.locator('script').count(), 0)
    assert.equal(await isolated.locator('html').getAttribute('data-widget'), null)
    assert.equal(await isolated.locator('iframe').getAttribute('sandbox'), 'allow-scripts')
    assert.equal(await isolated.frameLocator('iframe').locator('html').evaluate(() => globalThis.origin), 'null')
    console.log('Embed block editing, localization, validation, preview alignment, and script isolation passed.')
  },
)))
