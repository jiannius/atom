import { test, expect } from '@playwright/test'
import { open } from './controls-helpers.js'

// The modal's close button, with an <atom:form> in the dialog (#293). The form is `relative` and the button's wrapper is `absolute`, both with
// `z-index: auto`, so they stack in document order: the wrapper must stay after the slot (or get stacking of its own), or the form paints over the
// button, a real click lands on the form and the dialog stays open, while Escape and a script `.click()` still work, which is why a test using
// either would not notice. With `inset` the form covers the button; without it the form's corner overlaps the button's centre. These click with
// the pointer (no `force`, no dispatched event, no script click): Playwright's actionability check also refuses a target that something else is
// over, and the spec asserts the button is the topmost thing at its own centre.
// The rig has no Tailwind, so `absolute` comes from the consumer builds (`node tests/consumer/build.mjs`).

const settle = (locator) => locator.evaluate((el) => Promise.all(el.getAnimations().map((a) => a.finished.catch(() => null))))

for (const tw of ['floor', 'latest']) {
  test.describe(`modal close button over a form, ${tw} consumer build`, () => {
    for (const [name, extra] of [
      ['inset', '&inset=1'],
      ['default padding', ''],
      ['slide-over, inset', '&inset=1&slide=1'],
      ['slide-over, default padding', '&slide=1'],
    ]) {
      test(`${name}: a real click on the close button closes the dialog`, async ({ page }) => {
        await open(page, { path: 'modal-close-form', tw, extra })

        const dialog = page.getByTestId('dialog')
        await expect(dialog).toHaveAttribute('open', '')
        await settle(dialog)

        const close = dialog.locator('button[aria-label="Close"]')
        const box = await close.boundingBox()

        // the close button is what the pointer finds at its own centre
        expect(await close.evaluate((el, [x, y]) => document.elementFromPoint(x, y) === el || el.contains(document.elementFromPoint(x, y)), [box.x + box.width / 2, box.y + box.height / 2])).toBe(true)

        await close.click({ timeout: 3000 })

        await expect(dialog).not.toHaveAttribute('open', '')
        await expect(dialog).not.toHaveAttribute('data-open')
      })
    }
  })
}
