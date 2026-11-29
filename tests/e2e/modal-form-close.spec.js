import { test, expect } from '@playwright/test'

// Issue #293: an <atom:form> is `relative`, the modal's X wrapper is `absolute` after it in paint order with no
// z-index, so the form painted over the X and a real click landed on the form. Tests used to close a modal
// with Escape or a script .click(), neither of which asks what is under the pointer. This clicks with the
// mouse (no force, no dispatched click).
//
// Stacking is Tailwind utilities, which the rig lacks, so the page loads the consumer build
// (`node tests/consumer/build.mjs` first).

for (const tw of ['floor', 'latest']) {
  for (const [kind, name, open] of [
    ['an inset form', 'inset-form', 'inset'],
    ['a padded form', 'padded-form', 'padded'],
    ['a form in a slide-over', 'slide-form', 'slide'],
  ]) {
    test(`the X closes a modal holding ${kind} with a real click (${tw})`, async ({ page }) => {
      const css = await page.request.get(`/atom/e2e/consumer-css/${tw}`)
      expect(css.status(), 'run `node tests/consumer/build.mjs` first').toBe(200)

      await page.goto(`/atom/e2e/modal-form-close?tw=${tw}`)

      const dialog = page.locator(`dialog[x-data*="${name}"]`)
      await page.locator(`[data-open="${open}"]`).click()
      await expect(dialog).toBeVisible()

      const close = dialog.locator('button[aria-label="Close"]')
      await expect(close).toBeVisible()

      // a real pointer click: Playwright refuses it when another element (the form) is topmost at the X
      await close.click({ timeout: 5000 })
      await expect(dialog).toBeHidden()
    })
  }
}
