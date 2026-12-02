import { test, expect } from '@playwright/test'

// Issue #305: the dialog listened for keydown.escape only, which reaches it only while focus is inside. With focus on
// <body> (a re-render removed the focused button) Escape went to the browser, which closed the dialog natively through
// cancel -> close and skipped closeModal(): no `closed` event, `data-open` left behind, `escapable: false` ignored.
// Fixture: tests/Fixtures/ModalEscapeFixture.php.

const dialogFor = (page, name) => page.locator(`dialog[x-data*="${name}"]`)
const counter = (page, key) => page.evaluate((k) => window[k] || 0, key)
const blurToBody = (page) => page.evaluate(() => {
  document.activeElement?.blur()
  return document.activeElement === document.body
})

test('Escape with focus on the body runs closeModal(): closed fires once and the cleanup runs', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-basic')
  await page.locator('[data-open="basic"]').click()
  await expect(dialog).toBeVisible()
  await expect(dialog).toHaveAttribute('data-open', '')

  expect(await blurToBody(page)).toBe(true)
  await page.keyboard.press('Escape')

  await expect(dialog).toBeHidden()
  await expect(dialog).not.toHaveAttribute('data-open')
  await expect(dialog).not.toHaveAttribute('data-atom-modal')
  // wire:closed ran on the server, and the browser event ran once
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
  await page.waitForTimeout(300)
  expect(await counter(page, '__closed')).toBe(1)
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
})

test('Escape after a re-render removed the focused button still runs wire:closed', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-basic')
  await page.locator('[data-open="basic"]').click()
  await expect(dialog).toBeVisible()

  // the button is swapped for text by the server, so focus drops to the body
  await dialog.locator('[data-start]').click()
  await expect(dialog.locator('[data-running]')).toBeVisible()
  expect(await page.evaluate(() => document.activeElement === document.body)).toBe(true)

  await page.keyboard.press('Escape')
  await expect(dialog).toBeHidden()
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
  expect(await counter(page, '__closed')).toBe(1)
})

test('Escape with focus inside the dialog closes it once', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-basic')
  await page.locator('[data-open="basic"]').click()
  await expect(dialog).toBeVisible()

  await dialog.locator('[data-start]').focus()
  await page.keyboard.press('Escape')

  await expect(dialog).toBeHidden()
  await expect(dialog).not.toHaveAttribute('data-open')
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
  await page.waitForTimeout(300)
  expect(await counter(page, '__closed')).toBe(1)
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
})

test('escapable: false holds with focus on the body and with focus inside', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-locked')
  await page.locator('[data-open="locked"]').click()
  await expect(dialog).toBeVisible()

  expect(await blurToBody(page)).toBe(true)

  // Chromium lets a page prevent only a couple of cancels in a row, so a cancel listener alone passes two presses and fails the
  // third. Press four times with nothing in between and read the state after: an evaluate or an expect poll between presses
  // counts as user activation in Chromium and re-arms the cancel, which would hide the need for closedby="none".
  for (let i = 0; i < 4; i++) await page.keyboard.press('Escape')
  await page.waitForTimeout(300)
  await expect(dialog).toBeVisible()
  await expect(dialog).toHaveAttribute('data-open', '')
  expect(await counter(page, '__lockedClosed')).toBe(0)

  await dialog.getByRole('heading').click()
  await page.keyboard.press('Escape')
  await page.waitForTimeout(300)
  await expect(dialog).toBeVisible()
  expect(await counter(page, '__lockedClosed')).toBe(0)

  // the X still works
  await dialog.locator('button[aria-label="Close"]').click()
  await expect(dialog).toBeHidden()
  expect(await counter(page, '__lockedClosed')).toBe(1)
})

test('Escape closes only the top modal, with focus on the body', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const outer = dialogFor(page, 'esc-outer')
  const inner = dialogFor(page, 'esc-inner')
  await page.locator('[data-open="outer"]').click()
  await expect(outer).toBeVisible()
  await outer.locator('[data-open-inner]').click()
  await expect(inner).toBeVisible()

  expect(await blurToBody(page)).toBe(true)
  await page.keyboard.press('Escape')
  await expect(inner).toBeHidden()
  await expect(outer).toBeVisible()
  await expect(outer).toHaveAttribute('data-open', '')
  expect(await counter(page, '__innerClosed')).toBe(1)
  expect(await counter(page, '__outerClosed')).toBe(0)

  await page.keyboard.press('Escape')
  await expect(outer).toBeHidden()
  await expect(outer).not.toHaveAttribute('data-open')
  expect(await counter(page, '__outerClosed')).toBe(1)
  expect(await counter(page, '__innerClosed')).toBe(1)
})

test('a dialog closed natively still gets its cleanup and one closed event', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-basic')
  await page.locator('[data-open="basic"]').click()
  await expect(dialog).toBeVisible()

  // something other than closeModal() closes it (a form method="dialog", a cancel the browser will not let us prevent)
  await dialog.evaluate((el) => el.close())

  await expect(dialog).toBeHidden()
  await expect(dialog).not.toHaveAttribute('data-open')
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
  await page.waitForTimeout(300)
  expect(await counter(page, '__closed')).toBe(1)
})

test('a close and a reopen in one tick keeps the dialog open and says closed once', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-basic')
  await page.locator('[data-open="basic"]').click()
  await expect(dialog).toBeVisible()

  // what a host's `closed` handler or a Livewire response that closes and then shows does: the close event queued by the
  // first close() arrives after the dialog is open again
  await page.evaluate(() => {
    window.dispatchEvent(new CustomEvent('atom-modal-close', { detail: { name: 'esc-basic' } }))
    window.dispatchEvent(new CustomEvent('atom-modal-show', { detail: { name: 'esc-basic' } }))
  })
  await page.waitForTimeout(300)

  expect(await dialog.evaluate((el) => el.open)).toBe(true)
  await expect(dialog).toHaveAttribute('data-open', '')
  await expect(dialog).toHaveAttribute('data-atom-modal', 'true')
  // the one closed is the genuine close; the queued native close event must not add a second
  expect(await counter(page, '__closed')).toBe(1)
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
})

test('a dialog opened with a raw showModal() keeps the browser Escape', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-basic')
  // not opened by atom: no data-open
  await page.evaluate(() => document.querySelector('dialog[x-data*="esc-basic"]').showModal())
  await expect(dialog).toBeVisible()
  await expect(dialog).not.toHaveAttribute('data-open')

  expect(await blurToBody(page)).toBe(true)
  await page.keyboard.press('Escape')

  await expect(dialog).toBeHidden()
  expect(await counter(page, '__closed')).toBe(0)
})

test('Escape with focus on the body closes neither a non-escapable modal nor the escapable one under it', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const outer = dialogFor(page, 'esc-second')
  const pinned = dialogFor(page, 'esc-pinned')
  await page.locator('[data-open="outer2"]').click()
  await expect(outer).toBeVisible()
  await outer.locator('[data-open-pinned]').click()
  await expect(pinned).toBeVisible()

  expect(await blurToBody(page)).toBe(true)
  // nothing in between the presses (see the escapable: false test)
  for (let i = 0; i < 4; i++) await page.keyboard.press('Escape')
  await page.waitForTimeout(300)

  await expect(pinned).toBeVisible()
  await expect(pinned).toHaveAttribute('data-open', '')
  await expect(outer).toBeVisible()
  await expect(outer).toHaveAttribute('data-open', '')
  expect(await counter(page, '__pinnedClosed')).toBe(0)
  expect(await counter(page, '__outer2Closed')).toBe(0)
})

test('closing with the X dispatches closed once, not again from the close event', async ({ page }) => {
  await page.goto('/atom/e2e/modal-escape')

  const dialog = dialogFor(page, 'esc-basic')
  await page.locator('[data-open="basic"]').click()
  await expect(dialog).toBeVisible()

  await dialog.locator('button[aria-label="Close"]').click()
  await expect(dialog).toBeHidden()
  await page.waitForTimeout(300)
  expect(await counter(page, '__closed')).toBe(1)
  await expect(page.locator('[data-dismissed]')).toHaveText('1')
})
