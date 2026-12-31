const assert = require('node:assert/strict')
const path = require('node:path')
const { withBrowserHost, logIn, saveDraft, run } = require('./support/browser-host.cjs')
const invalidIframeSnippets = require('./support/invalid-iframe-snippets.json')

run(() => withBrowserHost(
  { name: 'iframe-wysiwyg', fixtures: path.join(__dirname, 'support/post-browser-fixtures.php') },
  async ({ browser, base, credentials, fixtures: { source } }) => {
    const page = await browser.newPage()
    page.setDefaultTimeout(8000)
    const src = 'https://www.youtube.com/embed/testVideo01?controls=0&rel=0'
    await page.route('https://www.youtube.com/**', route => route.fulfill({ body: 'Player' }))
    await logIn(page, base, credentials)
    await page.goto(`${base}/admin/posts/${source}/edit`)

    const body = page.locator('.tiptap:visible').first()
    const toolbarButton = page.getByRole('button', { name: 'Insert embed', exact: true }).first()
    const textarea = page.getByRole('textbox', { name: 'Iframe embed code' })
    const insert = page.getByRole('button', { name: 'Insert', exact: true })
    const original = await body.innerHTML()

    await body.press('End')
    for (let character = 0; character < 4; character++) await body.press('ArrowLeft')
    await toolbarButton.click()
    assert(await textarea.evaluate(element => element === document.activeElement))

    for (const input of [
      ...invalidIframeSnippets,
      '<script src="https://player.example/embed.js"></script>',
      '<iframe src="javascript:alert(1)"></iframe>'
    ]) {
      await textarea.fill(input)
      await insert.click()
      await page.getByRole('alert').filter({ hasText: 'Paste a single iframe' }).waitFor()
      assert.equal(await body.innerHTML(), original)
    }

    await page.getByRole('button', { name: 'Cancel', exact: true }).click()
    await textarea.waitFor({ state: 'hidden' })
    assert.equal(await body.innerHTML(), original)

    await toolbarButton.click()
    await textarea.fill(`<iframe width="320" height="315" src="${src.replace('&', '&amp;')}" title="YouTube video player" allow="camera" onload="ignored" allowfullscreen></iframe>`)
    await insert.click()
    await textarea.waitFor({ state: 'hidden' })

    const iframe = body.locator('iframe')
    await iframe.waitFor()
    assert.deepEqual(await body.locator('p').allTextContents().then(texts => texts.map(text => text.trim())), ['Link target', 'text'])
    assert.equal(await iframe.getAttribute('title'), 'YouTube video player')
    assert.equal(await iframe.getAttribute('sandbox'), 'allow-scripts allow-presentation allow-same-origin')
    assert.equal(await iframe.getAttribute('allow'), null)
    assert.equal(await iframe.getAttribute('onload'), null)

    const wrapper = body.locator('[data-wcms-iframe]')
    const frame = await iframe.boundingBox()
    await page.mouse.click(frame.x + frame.width / 2, frame.y + frame.height / 2)
    await body.locator('[data-wcms-iframe].ProseMirror-selectednode').waitFor()

    for (const alignment of ['right', 'left', 'center']) {
      await page.getByRole('button', { name: `align ${alignment}`, exact: true }).first().click()
      assert.equal(await wrapper.evaluate(element => getComputedStyle(element).textAlign), alignment)
      const [block, player] = await Promise.all([wrapper.boundingBox(), iframe.boundingBox()])
      const offset = { left: 0, center: (block.width - player.width) / 2, right: block.width - player.width }
      assert(Math.abs(player.x - block.x - offset[alignment]) < 1)
    }
    assert.deepEqual(await body.locator('p').evaluateAll(paragraphs => paragraphs.map(paragraph => paragraph.style.textAlign)), ['', ''])

    assert((await saveDraft(page, `/admin/posts/${source}`)).ok())
    await page.reload()
    await iframe.waitFor()
    assert.equal(await iframe.getAttribute('src'), src)
    assert.equal(await iframe.getAttribute('height'), '315')
    assert.equal(await wrapper.evaluate(element => getComputedStyle(element).textAlign), 'center')
    console.log('Iframe embed input, validation, alignment, and Post save and reload passed.')
  },
))
