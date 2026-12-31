const assert = require('node:assert/strict')

async function checkSpacingTabs (page, settings) {
  const tabList = settings.getByRole('tablist')
  const spacingTab = tabList.getByRole('tab', { name: 'Spacing' })
  const advancedTab = tabList.getByRole('tab', { name: 'Advanced' })
  const spacing = settings.getByRole('tabpanel', { name: 'Spacing' })
  const advanced = settings.getByRole('tabpanel', { name: 'Advanced' })

  await spacing.waitFor()
  assert.equal(await advanced.isHidden(), true)
  assert.equal(await spacingTab.getAttribute('aria-selected'), 'true')
  assert.equal(await spacingTab.getAttribute('aria-controls'), await spacing.getAttribute('id'))
  assert.equal(await spacing.getAttribute('aria-labelledby'), await spacingTab.getAttribute('id'))

  const groups = spacing.locator('.wcms-spacing-settings__group')
  assert.deepEqual(await groups.getByRole('heading').allTextContents(), ['Padding', 'Margin'])
  const sides = ['Top', 'Right', 'Bottom', 'Left']
  for (const group of await groups.all()) {
    assert.deepEqual((await group.locator('.input__label').allInnerTexts()).map(label => label.trim()), sides)
  }

  const viewport = page.viewportSize()
  const grids = groups.locator('.wcms-spacing-settings__grid')
  for (const [width, columns] of [[viewport.width, 4], [900, 2]]) {
    await page.setViewportSize({ width, height: viewport.height })
    const layout = await grids.evaluateAll(elements => elements.map(grid => ({
      columns: getComputedStyle(grid).gridTemplateColumns.split(' ').length,
      fieldMargins: [...grid.querySelectorAll('.input')].map(field => getComputedStyle(field).marginTop)
    })))
    for (const group of layout) {
      assert.equal(group.columns, columns)
      assert.deepEqual(group.fieldMargins, sides.map(() => '0px'))
    }
  }
  await page.setViewportSize(viewport)

  await spacingTab.press('ArrowRight')
  assert.equal(await advancedTab.evaluate(tab => tab === document.activeElement), true)
  assert.equal(await spacingTab.getAttribute('aria-selected'), 'true')
  await page.keyboard.press('Enter')
  await advanced.waitFor()
  assert.equal(await spacing.isHidden(), true)
  assert.equal(await advancedTab.getAttribute('aria-selected'), 'true')
  assert.equal(await advancedTab.getAttribute('aria-controls'), await advanced.getAttribute('id'))
  assert.equal(await advanced.getAttribute('aria-labelledby'), await advancedTab.getAttribute('id'))
}

module.exports = { checkSpacingTabs }
