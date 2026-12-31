const assert = require('node:assert/strict')
const path = require('node:path')
const { withBrowserHost, logIn, run } = require('./support/browser-host.cjs')

const PAGE_SIZE = 120

run(() => withBrowserHost(
  { name: 'icon-picker', fixtures: path.join(__dirname, 'support/icon-picker-browser-fixtures.php') },
  async ({ browser, base, credentials, fixtures: { menuId, itemId } }) => {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } })
    page.setDefaultTimeout(10000)
    const errors = []
    page.on('pageerror', error => errors.push(error.message))

    await logIn(page, base, credentials)
    await page.goto(`${base}/admin/menus/${menuId}/menuItems/${itemId}/edit`)
    await page.getByRole('button', { name: /Choose icon/ }).click()

    const dialog = page.locator('.wcms-icon-picker__dialog')
    const options = dialog.locator('[role="option"]')
    const count = dialog.locator('.wcms-icon-picker__count')
    await options.first().waitFor()

    assert.equal(await options.count(), PAGE_SIZE, 'The picker must render one page of results')
    const total = Number((await count.innerText()).match(/of (\d+)/)[1])
    assert.ok(total > 2000, `The catalog must hold more than 2,000 icons, got ${total}`)
    await count.getByRole('button', { name: 'Show more' }).click()
    assert.equal(await options.count(), PAGE_SIZE * 2, 'Show more must reveal the next page')
    const focusedAfterMore = await page.evaluate(() => document.activeElement?.id)
    assert.equal(focusedAfterMore, await options.nth(PAGE_SIZE).getAttribute('id'), 'Show more must focus the first new result')

    // Render "file-search" first, then widen to "search": Vue keeps that node and appends the others,
    // while "search…" prefix matches are displayed before it.
    const search = dialog.getByRole('combobox', { name: 'Search icons' })
    await search.fill('file-search')
    await page.waitForTimeout(300)
    await search.fill('search')
    await page.waitForTimeout(300)
    const shown = (await options.allInnerTexts()).map(text => text.trim())
    assert.ok(shown.length < PAGE_SIZE && shown.indexOf('File Search') > 2, `The widened search must re-rank results: ${shown}`)

    await search.press('ArrowDown')
    await page.keyboard.press('ArrowRight')
    await page.keyboard.press('ArrowRight')
    const focused = await page.evaluate(() => document.activeElement?.id)
    assert.equal(focused, await options.nth(2).getAttribute('id'), 'Focus must move through results in displayed order')

    const expectedKey = (await options.nth(2).innerText()).trim()
    await page.keyboard.press('Enter')
    await dialog.waitFor({ state: 'hidden' })
    const summary = (await page.locator('.wcms-icon-picker__summary').innerText()).trim()
    assert.ok(summary.startsWith(expectedKey), `Enter must select the focused icon "${expectedKey}", got "${summary}"`)

    assert.deepEqual(errors, [], 'The picker must not raise JavaScript errors')
    console.log('Icon picker paging and keyboard focus checks passed')
  },
))
