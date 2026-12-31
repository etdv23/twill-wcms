const assert = require('node:assert/strict')
const path = require('node:path')
const { withBrowserHost, logIn, run } = require('./support/browser-host.cjs')

async function pickPage (page, label, title) {
  await page.getByRole('button', { name: `Add ${label}`, exact: true }).click()
  const picker = page.locator('.modal--browser.modal--active')
  await picker.getByText(title, { exact: true }).click()
  await picker.getByRole('button', { name: /^(Attach|Insert)/ }).click()
  await picker.waitFor({ state: 'hidden' })
}

async function checkSettings (page, base, credentials) {
  await logIn(page, base, credentials)
  await page.goto(`${base}/admin/settings/list/site`)

  const siteName = page.locator('input[name$="[site_name]"]')
  await siteName.fill('Browser Site')
  await pickPage(page, 'home page', 'Browser Welcome')
  await pickPage(page, 'not-found page', 'Browser Lost')

  const [save] = await Promise.all([
    page.waitForResponse(response => response.request().method() === 'PUT' && new URL(response.url()).pathname.startsWith('/admin/settings/update/')),
    page.getByRole('button', { name: 'Update', exact: true }).click()
  ])
  assert(save.ok(), `The settings update must succeed, got ${save.status()}.`)

  await page.reload()
  assert.equal(await siteName.inputValue(), 'Browser Site')
  for (const title of ['Browser Welcome', 'Browser Lost']) {
    await page.locator('.browserField__table').getByText(title, { exact: true }).waitFor()
  }

  assert.equal(await page.locator('input[name$="[title_pattern]"], input[name$="[email]"]').count(), 0, 'The Site tab must hold only its own sections.')

  for (const [group, label, field] of [['global-metadata', 'Metadata', 'title_pattern'], ['contact', 'Contact', 'email'], ['site', 'Site', 'site_name']]) {
    const tab = page.locator(`a[href$="/admin/settings/list/${group}"]`).filter({ hasText: label }).first()
    await Promise.all([page.waitForURL(`**/admin/settings/list/${group}`), tab.click()])
    await page.locator(`input[name$="[${field}]"]`).waitFor()
  }

  const home = await page.goto(`${base}/`)
  assert.equal(home.status(), 200)
  assert.equal(await page.title(), 'Browser Welcome | Browser Site')

  const missing = await page.goto(`${base}/browser-does-not-exist`)
  assert.equal(missing.status(), 404)
  assert.equal(await page.title(), 'Browser Lost | Browser Site')
}

run(() => withBrowserHost(
  { name: 'site-settings', fixtures: path.join(__dirname, 'support/site-settings-browser-fixtures.php') },
  async ({ browser, base, credentials }) => {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
    page.setDefaultTimeout(7000)
    await checkSettings(page, base, credentials)
    console.log('Site settings saved in the Site tab drive the site root and the not-found page, and the Metadata and Contact tabs load their own sections.')
  },
))
