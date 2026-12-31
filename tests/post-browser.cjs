const assert = require('node:assert/strict')
const path = require('node:path')
const { withBrowserHost, logIn, saveDraft, run } = require('./support/browser-host.cjs')

async function checkEditing (page, base, credentials, { source, destination }) {
  await logIn(page, base, credentials)
  await page.goto(`${base}/admin/posts/${source}/edit`)

  const body = page.locator('.tiptap:visible').first()
  await body.press('Control+a')
  await page.locator('.wysiwyg__menubar button').filter({ hasText: /^link$/ }).click()
  await page.getByText('Select internal content', { exact: true }).click()
  const picker = page.locator('.modal--browser.modal--active')
  await picker.getByRole('option', { name: 'Pages' }).waitFor()
  await picker.getByRole('option', { name: 'Posts' }).click()
  await picker.getByText('Browser destination', { exact: true }).click()
  await picker.getByRole('button', { name: 'Select', exact: true }).click()
  await page.locator('.modal--link').getByRole('button', { name: 'Save', exact: true }).click()

  const tag = page.locator('.input-wrapper-post_tag_selection .vs__search')
  await tag.click()
  await page.getByRole('option', { name: 'Browser Existing' }).click()
  await tag.fill('Browser New')
  await tag.press('Enter')

  await page.getByRole('button', { name: 'Add categories' }).click()
  await picker.getByText('Browser Alpha', { exact: true }).click()
  await picker.getByText('Browser Beta', { exact: true }).click()
  await picker.getByRole('button', { name: 'Attach categories' }).click()
  const rows = page.locator('.browserField__table tr')
  const handles = rows.locator('.drag__handle--drag')
  await handles.nth(1).dragTo(handles.nth(0))
  const order = ['Browser Beta', 'Browser Alpha']
  assert.deepEqual((await rows.allInnerTexts()).map(text => text.trim()), order)

  const save = await saveDraft(page, `/admin/posts/${source}`)
  assert(save.ok(), 'The Post update must succeed.')
  const payload = save.request().postDataJSON()
  assert.deepEqual(payload.browsers.categories.map(category => category.name), order)
  assert.match(Object.values(payload.content).join(''), /#twillInternalLink::/)

  await page.reload()
  const link = body.locator('a[href^="#twillInternalLink::"]')
  await link.waitFor()
  assert.equal(await link.getAttribute('href'), `#twillInternalLink::Etdv\\Wcms\\Twill\\Capsules\\Posts\\Models\\Post#${destination}`)
  assert.deepEqual((await rows.allInnerTexts()).map(text => text.trim()), order)
  const labels = await page.locator('.input-wrapper-post_tag_selection .vs__selected').allTextContents()
  assert.deepEqual(labels.map(text => text.trim()).sort(), ['Browser Existing', 'Browser New'])
}

run(() => withBrowserHost(
  { name: 'post-browser', fixtures: path.join(__dirname, 'support/post-browser-fixtures.php') },
  async ({ browser, base, credentials, fixtures }) => {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
    page.setDefaultTimeout(7000)
    await checkEditing(page, base, credentials, fixtures)
    console.log('Post link, tag assignments and category order survived a browser save and reload.')
  },
))
