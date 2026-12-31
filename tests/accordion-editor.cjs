const assert = require('node:assert/strict')
const path = require('node:path')
const { withBrowserHost, logIn, run } = require('./support/browser-host.cjs')
const { checkSpacingTabs } = require('./tabs-spacing.cjs')

const columnCount = panel => panel.evaluate(
  element => getComputedStyle(element.firstElementChild).gridTemplateColumns.split(' ').length,
)

run(() => withBrowserHost(
  { name: 'accordion-editor', fixtures: path.join(__dirname, 'support/accordion-browser-fixtures.php') },
  async ({ browser, base: baseUrl, credentials, fixtures: { pageId } }) => {
    const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } })
    const page = await context.newPage()
    const failures = []
    const assets = []
    page.on('pageerror', error => failures.push(error.message))
    page.on('response', response => {
      if (response.url().includes('/vendor/etdv/twill-wcms/')) {
        assets.push(`${response.status()} ${response.url()}`)
      }
    })
    page.on('requestfailed', request => {
      if (request.url().includes('/vendor/etdv/twill-wcms/')) {
        assets.push(`FAILED ${request.url()}`)
      }
    })

    await logIn(page, baseUrl, credentials)
    await page.goto(`${baseUrl}/admin/pages/${pageId}/edit`)

    const addItem = page.getByRole('button', { name: /Add accordion item/i })
    const rows = page.locator('.content:has(> .content__trigger button:text-matches("Add accordion item", "i"))')
      .locator('> .content__content .content__item')
    const before = await rows.count()
    await addItem.click()
    await assert.doesNotReject(rows.nth(before).waitFor({ timeout: 5000 }))
    assert.equal(await rows.count(), before + 1, 'Twill\'s native repeater must add a row')
    assert.equal(
      await page.locator('[name*="[accordion_item_content]"]').count(),
      before + 1,
      'Every item must expose enhanced Rich Text directly',
    )
    assert.equal(
      await page.getByRole('button', { name: 'Item content', exact: true }).count(),
      0,
      'Accordion items must not expose a nested block editor',
    )

    const settings = page.locator('details').last()
    await settings.locator('summary').click()
    await checkSpacingTabs(page, settings)
    const advanced = settings.getByRole('tabpanel', { name: 'Advanced' })
    assert.equal(await columnCount(advanced), 2, 'Advanced must use a two-column grid')
    assert.ok(
      await advanced.getByText('Output FAQ schema').count() > 0,
      'Advanced must keep the FAQ schema checkbox',
    )

    await page.getByRole('link', { name: /Preview changes/ }).click()
    await page.waitForSelector('.previewer iframe')
    const frame = page.frames().find(candidate => candidate !== page.mainFrame())
    const trigger = frame.locator('button[data-twe-collapse-init]').first()
    await trigger.waitFor()
    const panelId = await trigger.getAttribute('aria-controls')
    const panel = frame.locator(`#${panelId}`)

    const styles = await trigger.evaluate(element => {
      const computed = getComputedStyle(element)
      return { display: computed.display, padding: computed.paddingLeft, weight: computed.fontWeight }
    })
    assert.equal(styles.display, 'flex', 'Package Tailwind CSS must style the trigger')
    assert.equal(styles.padding, '20px', 'Package Tailwind CSS must apply trigger padding')
    assert.equal(styles.weight, '600', 'Package Tailwind CSS must apply trigger font weight')

    assert.equal(await trigger.getAttribute('aria-expanded'), 'true', 'The first panel starts open')
    assert.ok(await panel.isVisible(), 'The first panel starts visible')

    await trigger.press('Enter')
    await frame.waitForFunction(
      id => !document.getElementById(id).hasAttribute('data-twe-collapse-collapsing'),
      panelId,
    )
    assert.equal(await trigger.getAttribute('aria-expanded'), 'false', 'Keyboard activation collapses the panel')
    assert.ok(await panel.isHidden(), 'Preview JavaScript must hide the collapsed panel')

    assert.equal(assets.length, 2, `Preview must request the published CSS and JS, got: ${assets}`)
    assert.ok(assets.every(asset => asset.startsWith('200 ')), `Published assets must load: ${assets}`)
    assert.deepEqual(failures, [], 'The editor and preview must not raise JavaScript errors')
    console.log('Accordion editor and preview checks passed')
  },
))
