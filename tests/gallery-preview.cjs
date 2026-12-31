const assert = require('node:assert/strict')
const path = require('node:path')
const { setTimeout: delay } = require('node:timers/promises')
const { withBrowserHost, logIn, run } = require('./support/browser-host.cjs')

const activeSlide = carousel => carousel.evaluate(element => [...element.querySelectorAll('[data-twe-carousel-item]')]
  .findIndex(slide => slide.hasAttribute('data-twe-carousel-active')))

const currentIndicator = carousel => carousel.evaluate(element => [...element.querySelectorAll('[data-twe-carousel-indicators] button')]
  .findIndex(button => button.getAttribute('aria-current') === 'true'))

const imageSizes = { 1: [1200, 800], 2: [800, 1200], 3: [1200, 400] }

// Slides after the first are lazy-loaded, so wait for the shown slide's image before measuring.
const activeImageLoaded = carousel => carousel.locator('[data-twe-carousel-item][data-twe-carousel-active] img')
  .evaluate(image => image.decode())

const carouselHeight = carousel => carousel.evaluate(element => element.getBoundingClientRect().height)

const visibleSlides = carousel => carousel.evaluate(element => [...element.querySelectorAll('[data-twe-carousel-item]')]
  .filter(slide => getComputedStyle(slide).display !== 'none').length)

run(() => withBrowserHost(
  { name: 'gallery-preview', fixtures: path.join(__dirname, 'support/gallery-browser-fixtures.php') },
  async ({ browser, base: baseUrl, credentials, fixtures: { pageId } }) => {
    const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } })
    const page = await context.newPage()
    const failures = []
    const assets = []
    const lightboxRequests = []
    page.on('pageerror', error => failures.push(error.message))
    context.on('request', request => {
      if (/lite-?light|lightbox/i.test(request.url())) lightboxRequests.push(request.url())
    })
    context.on('response', response => {
      if (response.url().includes('/vendor/etdv/twill-wcms/')) assets.push(`${response.status()} ${response.url()}`)
    })
    context.on('requestfailed', request => {
      if (request.url().includes('/vendor/etdv/twill-wcms/')) assets.push(`FAILED ${request.url()}`)
    })

    // Stub the missing fixture media without losing the aspect ratios under test.
    await context.route(/\/img\/gallery\//, route => {
      const [width, height] = imageSizes[route.request().url().match(/-(\d)\.jpg/)[1]]
      route.fulfill({
        contentType: 'image/svg+xml',
        body: `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><rect width="100%" height="100%" fill="#888"/></svg>`,
      })
    })

    await logIn(page, baseUrl, credentials)
    await page.goto(`${baseUrl}/admin/pages/${pageId}/edit`)
    await page.getByRole('link', { name: /Preview changes/ }).click()
    await page.waitForSelector('.previewer iframe')
    const frame = page.frames().find(candidate => candidate !== page.mainFrame())
    frame.on('pageerror', error => failures.push(error.message))

    const carousels = frame.locator('[data-twe-carousel-init]')
    await carousels.first().waitFor()
    assert.equal(await carousels.count(), 2, 'Both galleries must render as carousels')
    // TW Elements marks the active slide with `!block` once it has initialized a carousel.
    await frame.waitForFunction(() => [...document.querySelectorAll('[data-twe-carousel-init]')]
      .every(carousel => carousel.querySelector('[data-twe-carousel-item][data-twe-carousel-active]')?.classList.contains('!block')))
    const [first, second] = [carousels.nth(0), carousels.nth(1)]
    assert.notEqual(await first.getAttribute('id'), await second.getAttribute('id'), 'Carousel IDs must be unique')

    for (const carousel of [first, second]) {
      assert.equal(await activeSlide(carousel), 0, 'The first slide starts active')
      assert.equal(await visibleSlides(carousel), 1, 'Only the first slide starts visible')
      assert.equal(await currentIndicator(carousel), 0, 'The first indicator starts current')
    }
    assert.equal(
      await frame.locator('img[data-lightbox]').count(),
      6,
      'Every gallery image must carry a lightbox URL, including hidden slides',
    )

    await activeImageLoaded(first)
    const heightBefore = await carouselHeight(first)
    assert.ok(heightBefore > 0, 'The carousel must have a height')

    const pill = await first.locator('[data-twe-carousel-indicators]').evaluate(element => {
      const { backgroundColor } = getComputedStyle(element)
      const { width } = element.getBoundingClientRect()
      return { backgroundColor, width, frame: element.parentElement.getBoundingClientRect().width }
    })
    assert.match(
      pill.backgroundColor,
      /^(rgba\(0, 0, 0, 0\.5\)|oklab\(0 0 0 \/ 0\.5\))$/,
      'Indicators must sit on a dark translucent pill',
    )
    assert.ok(pill.width < pill.frame / 2, 'The indicator pill must wrap only the indicators')

    for (const direction of ['prev', 'next']) {
      const arrow = await first.locator(`button[data-twe-slide="${direction}"]`).evaluate(element => {
        const style = getComputedStyle(element)
        const box = element.getBoundingClientRect()
        const frame = element.parentElement.getBoundingClientRect()
        return {
          backgroundColor: style.backgroundColor,
          radius: style.borderRadius,
          width: box.width,
          height: box.height,
          centreOffset: Math.abs((box.top + box.height / 2) - (frame.top + frame.height / 2)),
        }
      })
      assert.match(
        arrow.backgroundColor,
        /^(rgba\(0, 0, 0, 0\.5\)|oklab\(0 0 0 \/ 0\.5\))$/,
        `The ${direction} arrow must have a dark translucent background`,
      )
      assert.equal(arrow.width, 40, `The ${direction} arrow must be a small circle`)
      assert.equal(arrow.height, 40, `The ${direction} arrow must be a small circle`)
      assert.notEqual(arrow.radius, '0px', `The ${direction} arrow must be rounded`)
      assert.ok(arrow.centreOffset < 1, `The ${direction} arrow must be vertically centred`)
    }

    const next = first.locator('button[data-twe-slide="next"]')
    await next.focus()
    await next.press('Enter')
    await frame.waitForFunction(
      id => document.querySelectorAll(`#${id} [data-twe-carousel-item]`)[1].hasAttribute('data-twe-carousel-active'),
      await first.getAttribute('id'),
    )
    await delay(800)
    assert.equal(await activeSlide(first), 1, 'Keyboard activation of next shows the second slide')
    assert.equal(await visibleSlides(first), 1, 'Only the second slide is visible after the transition')
    assert.equal(await currentIndicator(first), 1, 'The second indicator becomes current')
    assert.equal(await activeSlide(second), 0, 'The other carousel is unaffected')
    await activeImageLoaded(first)
    assert.equal(await carouselHeight(first), heightBefore, 'A portrait slide must not change the carousel height')

    await next.press('Enter')
    await frame.waitForFunction(
      id => document.querySelectorAll(`#${id} [data-twe-carousel-item]`)[2].hasAttribute('data-twe-carousel-active'),
      await first.getAttribute('id'),
    )
    await delay(800)
    await activeImageLoaded(first)
    assert.equal(await carouselHeight(first), heightBefore, 'A wide slide must not change the carousel height')
    await first.locator('button[data-twe-slide="prev"]').press('Enter')
    await frame.waitForFunction(
      id => document.querySelectorAll(`#${id} [data-twe-carousel-item]`)[1].hasAttribute('data-twe-carousel-active'),
      await first.getAttribute('id'),
    )
    await delay(800)

    await delay(5500)
    assert.equal(await activeSlide(first), 1, 'The carousel must not advance on its own')
    assert.equal(await activeSlide(second), 0, 'The untouched carousel must not advance on its own')

    const trigger = frame.locator('button[data-twe-collapse-init]').first()
    const panelId = await trigger.getAttribute('aria-controls')
    assert.equal(await trigger.getAttribute('aria-expanded'), 'true', 'The accordion still starts open')
    await trigger.press('Enter')
    await frame.waitForFunction(
      id => !document.getElementById(id).hasAttribute('data-twe-collapse-collapsing'),
      panelId,
    )
    assert.equal(await trigger.getAttribute('aria-expanded'), 'false', 'The accordion still collapses')
    assert.ok(await frame.locator(`#${panelId}`).isHidden(), 'The collapsed accordion panel is hidden')

    assert.equal(assets.length, 2, `Preview must request the published CSS and JS, got: ${assets}`)
    assert.ok(assets.every(asset => asset.startsWith('200 ')), `Published assets must load: ${assets}`)
    assert.deepEqual(lightboxRequests, [], 'The package must not load a lightbox')
    assert.deepEqual(failures, [], 'The editor and preview must not raise JavaScript errors')
    console.log('Gallery preview checks passed')
  },
))
