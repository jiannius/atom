import { test, expect } from '@playwright/test'
import { open } from './controls-helpers.js'

// `<atom:table sticky-checked-bar>`: the checked bar ("N selected" and the bulk actions) stays under the shell's bar while the page
// scrolls past a long table, opaque and above the column headers and rows, and leaves with the table at its end, under the shell's
// bar. On a real Livewire table with one row ticked, on the consumer's Tailwind, floor and latest.

const bar = (page) => page.locator('[data-atom-table-checked]')
const box = (locator) => locator.evaluate((el) => { const r = el.getBoundingClientRect(); return { top: r.top, bottom: r.bottom, left: r.left, right: r.right, height: r.height } })
const scrollTo = (page, y) => page.evaluate((y) => window.scrollTo(0, y), y)
const documentTop = (locator) => locator.evaluate((el) => el.getBoundingClientRect().top + window.scrollY)

const show = async (page, { tw, frameless = false, tone = null, pin = true, extra = '', width = 1280 }) => {
  await page.setViewportSize({ width, height: 700 })
  await open(page, { path: 'table-checked', tw, extra: `&rows=60${pin ? '&pin=1' : ''}${frameless ? '&frameless=1' : ''}${tone ? `&tone=${tone}` : ''}${extra}` })
  await expect(bar(page)).toBeVisible()
}

/** Whether the bar is what a pointer hits, at points across it. */
const onTop = (page) => bar(page).evaluate((el) => {
  const r = el.getBoundingClientRect()

  return [0.05, 0.3, 0.5, 0.7, 0.95].flatMap((x) => [0.15, 0.5, 0.85].map((y) => el.contains(document.elementFromPoint(r.left + r.width * x, r.top + r.height * y))))
    .every(Boolean)
})

/** The alpha of the bar's own fill, 0 to 255, read from a canvas so any colour syntax counts. */
const fillAlpha = (page) => bar(page).evaluate((el) => {
  const canvas = document.createElement('canvas')
  canvas.width = canvas.height = 1
  const g = canvas.getContext('2d')
  g.fillStyle = getComputedStyle(el).backgroundColor
  g.fillRect(0, 0, 1, 1)

  return g.getImageData(0, 0, 1, 1).data[3]
})

/** Scroll so that what `locator` is starts a little below the offset the bar sticks to: it is then under the bar. */
const scrollUnder = async (page, locator, offset = 0) => scrollTo(page, await documentTop(locator) - offset - 4)

for (const tw of ['floor', 'latest']) {
  test.describe(`the sticky checked bar, ${tw} consumer build`, () => {
    for (const frameless of [false, true]) {
      for (const tone of [null, 'accent']) {
        const shape = `${frameless ? 'frameless' : 'framed'}${tone ? ' accent' : ''}`

        test(`${shape}: stays at the top, opaque and over the column headers and rows`, async ({ page }) => {
          await show(page, { tw, frameless, tone })
          expect(await fillAlpha(page)).toBe(255)

          // the column headers under it
          const head = page.locator('[data-atom-table-columns]')
          await scrollUnder(page, head)
          expect(await page.evaluate(() => window.scrollY)).toBeGreaterThan(0)
          expect((await box(bar(page))).top).toBeCloseTo(0, 0)
          expect((await box(head)).top).toBeLessThan((await box(bar(page))).bottom)
          expect(await onTop(page)).toBe(true)

          // and the rows, far down
          await scrollTo(page, 900)
          expect((await box(bar(page))).top).toBeCloseTo(0, 0)
          expect(await onTop(page)).toBe(true)
        })
      }

      const shape = frameless ? 'frameless' : 'framed'

      test(`${shape}: looks like a bar`, async ({ page }) => {
        await show(page, { tw, frameless })

        const style = await bar(page).evaluate((el) => {
          const s = getComputedStyle(el)

          return { top: s.borderTopWidth, bottom: s.borderBottomWidth, left: s.borderLeftWidth, radius: parseFloat(s.borderTopLeftRadius), padding: parseFloat(s.paddingLeft), z: s.zIndex }
        })

        // framed: a bordered, rounded strip of its own; frameless: the panel's strip with its hairline
        expect(style).toMatchObject(frameless ? { top: '0px', bottom: '1px', left: '0px', radius: 0, z: '5' } : { top: '1px', bottom: '1px', left: '1px', z: '5' })
        if (!frameless) expect(style.radius).toBeGreaterThan(0)
        expect(style.padding).toBeGreaterThanOrEqual(12)
      })

      test(`${shape}: sticks below --atom-shell-bar-h`, async ({ page }) => {
        await show(page, { tw, frameless })
        await page.evaluate(() => document.documentElement.style.setProperty('--atom-shell-bar-h', '80px'))
        await scrollTo(page, 900)

        expect((await box(bar(page))).top).toBeCloseTo(80, 0)
        expect(await onTop(page)).toBe(true)
      })

      test(`${shape}: without the prop it scrolls away`, async ({ page }) => {
        await show(page, { tw, frameless, pin: false })
        expect(await bar(page).evaluate((el) => getComputedStyle(el).position)).toBe('static')

        await scrollTo(page, 900)
        expect((await box(bar(page))).bottom).toBeLessThan(0)
      })
    }

    for (const shell of ['sidebar', 'header']) {
      test(`in the ${shell} shell: sticks under the shell's bar, and leaves under it at the end of the table`, async ({ page }) => {
        await show(page, { tw, extra: `&shell=${shell}` })

        const shellBar = page.locator(shell === 'sidebar' ? '[data-atom-header]' : '[data-atom-header-bar]')
        await scrollTo(page, 900)

        const top = (await box(shellBar)).bottom
        expect(top).toBeGreaterThan(40)
        expect((await box(bar(page))).top).toBeCloseTo(top, 0)
        expect(await onTop(page)).toBe(true)

        // past the table's end the bar goes with it, and the shell's bar is the one on top where they overlap
        const table = page.locator('[data-atom-table]')
        await scrollTo(page, await documentTop(table) + (await box(table)).height - top)
        const b = await box(bar(page))
        expect(b.top).toBeLessThan(top - 10)
        expect(b.bottom).toBeGreaterThan(0)

        expect(await bar(page).evaluate((el, selector) => {
          const r = el.getBoundingClientRect()
          const header = document.querySelector(selector)

          return header.contains(document.elementFromPoint(r.left + r.width / 2, Math.max(r.top, 0) + 4))
        }, shell === 'sidebar' ? '[data-atom-header]' : '[data-atom-header-bar]')).toBe(true)
      })
    }

    // WCAG 2.4.11: going back up with Shift+Tab, the browser must not leave the focused control under the stuck bar
    // on a phone the bar wraps, so it is several times taller: three bulk actions and the sticky selection's own controls
    const phone = { width: 390, extra: '&buttons=3&sticky=1' }

    for (const [shape, options] of [
      ['framed', {}], ['frameless', { frameless: true }], ['in the sidebar shell', { extra: '&shell=sidebar' }], ['in the header shell', { extra: '&shell=header' }],
      ['framed at 390px with a wrapped bar', phone], ['frameless at 390px with a wrapped bar', { ...phone, frameless: true }],
    ]) {
      test(`${shape}: Shift+Tab up the table never leaves the focused checkbox under the bar`, async ({ page }) => {
        await show(page, { tw, ...options })
        if (options.width) expect((await box(bar(page))).height).toBeGreaterThan(120)

        await page.locator('[data-atom-table-rows] [role="checkbox"]').nth(49).evaluate((el) => {
          el.scrollIntoView({ block: 'center' })
          el.focus()
        })

        // rows 49 to 1 and then the header's select-all box, until the focus is on a control of the bar itself
        const hidden = []
        let steps = 0

        for (; steps < 60; steps++) {
          await page.keyboard.press('Shift+Tab')

          const state = await page.evaluate(() => {
            const el = document.activeElement
            if (document.querySelector('[data-atom-table-checked]').contains(el)) return { inBar: true }

            const r = el.getBoundingClientRect()
            const seen = [r.top + 1, r.top + r.height / 2, r.bottom - 1].every((y) => el.contains(document.elementFromPoint(r.left + r.width / 2, y)))

            return { name: `${el.closest('tr')?.textContent.trim() || 'header'}`, seen }
          })

          if (state.inBar) break
          if (!state.seen) hidden.push(state.name)
        }

        expect(hidden).toEqual([])
        expect(steps).toBe(50)
      })
    }

    test('a panel that hides its overflow is the scroll container it sticks to, so it scrolls away', async ({ page }) => {
      await show(page, { tw, frameless: true, extra: '&host=hidden' })
      expect(await bar(page).evaluate((el) => getComputedStyle(el).position)).toBe('sticky')

      await scrollTo(page, 900)
      expect((await box(bar(page))).bottom).toBeLessThan(0)
    })
  })
}
