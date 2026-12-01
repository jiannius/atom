import { test, expect } from '@playwright/test'
import { open } from './controls-helpers.js'

// A text-selection drag that starts in a field inside a dismissible modal and is released on the backdrop must not close it (#303). The browser fires
// that click on the <dialog> (the common ancestor of the field and ::backdrop) with a point outside its box, which read as a click on the backdrop.
// Real pointer events (page.mouse), no dispatched click. The rig has no Tailwind, so the fixture runs on the consumer builds (`node tests/consumer/build.mjs`).

const settle = (locator) => locator.evaluate((el) => Promise.all(el.getAnimations().map((a) => a.finished.catch(() => null))))

/** A point on the backdrop: left of the panel (the viewport is wider than a centred modal, and a slide-over sits on the right). */
const backdropPoint = async (dialog) => {
  const box = await dialog.boundingBox()
  return { x: Math.max(5, box.x / 2), y: box.y + box.height / 2 }
}

/** Press inside the field, drag out to the backdrop, release. */
const dragFieldToBackdrop = async (page, dialog) => {
  const from = await dialog.locator('input').boundingBox()
  const to = await backdropPoint(dialog)
  expect(to.x).toBeLessThan((await dialog.boundingBox()).x)

  await page.mouse.move(from.x + from.width - 4, from.y + from.height / 2)
  await page.mouse.down()
  await page.mouse.move(to.x, to.y, { steps: 8 })
  await page.mouse.up()

  return to
}

for (const tw of ['floor', 'latest']) {
  for (const [kind, extra] of [['centred modal', ''], ['slide-over', '&slide=1']]) {
    test.describe(`${kind} backdrop drag, ${tw} consumer build`, () => {
      const prepare = async (page, more = '') => {
        await open(page, { path: 'modal-backdrop-drag', tw, extra: extra + more })
        const dialog = page.getByTestId('dialog')
        await expect(dialog).toHaveAttribute('open', '')
        await settle(dialog)
        return dialog
      }

      test('a drag from a field to the backdrop keeps the dialog open', async ({ page }) => {
        const dialog = await prepare(page)
        await dialog.locator('input').fill('some text to select')

        await dragFieldToBackdrop(page, dialog)

        await expect(dialog).toHaveAttribute('open', '')
        await expect(dialog).toHaveAttribute('data-open')
        await expect(dialog.locator('input')).toHaveValue('some text to select')
      })

      test('a plain click on the backdrop still closes it', async ({ page }) => {
        const dialog = await prepare(page)
        const to = await backdropPoint(dialog)

        await page.mouse.click(to.x, to.y)

        await expect(dialog).not.toHaveAttribute('open', '')
        await expect(dialog).not.toHaveAttribute('data-open')
      })

      test('a press on the backdrop released inside the panel keeps it open', async ({ page }) => {
        const dialog = await prepare(page)
        const from = await backdropPoint(dialog)
        const box = await dialog.boundingBox()

        await page.mouse.move(from.x, from.y)
        await page.mouse.down()
        await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2, { steps: 8 })
        await page.mouse.up()

        await expect(dialog).toHaveAttribute('open', '')
      })

      test('a click inside the panel keeps it open', async ({ page }) => {
        const dialog = await prepare(page)
        await dialog.locator('input').click()

        await expect(dialog).toHaveAttribute('open', '')
      })

      test('after a drag to the backdrop, a plain backdrop click still closes it (the press is not remembered)', async ({ page }) => {
        const dialog = await prepare(page)

        const to = await dragFieldToBackdrop(page, dialog)
        await expect(dialog).toHaveAttribute('open', '')

        await page.mouse.click(to.x, to.y)
        await expect(dialog).not.toHaveAttribute('open', '')
      })

      test('a click with no pointerdown before it (keyboard, script) outside the panel still closes it', async ({ page }) => {
        const dialog = await prepare(page)
        const to = await backdropPoint(dialog)

        await dialog.dispatchEvent('click', { bubbles: true, clientX: to.x, clientY: to.y })

        await expect(dialog).not.toHaveAttribute('open', '')
        await expect(dialog).not.toHaveAttribute('data-open')
      })

      test('a modal that is not dismissible stays open on a backdrop click', async ({ page }) => {
        const dialog = await prepare(page, '&dismissible=0')
        const to = await backdropPoint(dialog)

        await page.mouse.click(to.x, to.y)

        await expect(dialog).toHaveAttribute('open', '')
      })
    })
  }
}

// The command palette binds the same handlers (the docs demo).
test('command palette: a drag from the search field to the backdrop keeps it open, a plain click closes it', async ({ page }) => {
  const palette = page.locator('dialog[data-atom-command]')

  await page.goto('/atom/docs/command')
  await page.getByRole('button', { name: 'Open palette' }).click()
  await expect(palette).toBeVisible()

  const input = palette.locator('[data-atom-command-search]')
  await input.fill('some text to select')

  const from = await input.boundingBox()
  const box = await palette.boundingBox()
  const to = { x: Math.max(5, box.x / 2), y: box.y + box.height / 2 }
  expect(to.x).toBeLessThan(box.x)

  await page.mouse.move(from.x + from.width - 4, from.y + from.height / 2)
  await page.mouse.down()
  await page.mouse.move(to.x, to.y, { steps: 8 })
  await page.mouse.up()
  await expect(palette).toBeVisible()

  await page.mouse.click(to.x, to.y)
  await expect(palette).toBeHidden()
})
