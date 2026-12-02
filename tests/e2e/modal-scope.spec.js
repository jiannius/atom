import { test, expect } from '@playwright/test'

// Issue #307: a bare `wire:click="cancel"` inside <atom:modal> ran the modal's own Alpine method of that name instead of the
// component's Livewire method, because Livewire leaves an identifier alone when it is a key of an enclosing Alpine scope.
// The modal's internals must not share a name with a method a host is likely to have.
// Fixture: tests/Fixtures/ModalScopeFixture.php.

for (const [method, button, counter] of [
  ['cancel', 'data-cancel', 'data-cancelled'],
  ['cleanUp', 'data-clean-up', 'data-cleaned'],
  ['closedNatively', 'data-closed-natively', 'data-synced'],
]) {
  test(`wire:click="${method}" inside a modal calls the Livewire method and leaves the modal open`, async ({ page }) => {
    await page.goto('/atom/e2e/modal-scope')

    const dialog = page.locator('dialog[x-data*="scope-modal"]')
    await page.locator('[data-open]').click()
    await expect(dialog).toBeVisible()
    await expect(dialog).toHaveAttribute('data-open', '')

    await dialog.locator(`[${button}]`).click()

    await expect(page.locator(`[${counter}]`)).toHaveText('1')
    await page.waitForTimeout(300)
    await expect(dialog).toBeVisible()
    await expect(dialog).toHaveAttribute('data-open', '')
    expect(await page.evaluate(() => window.__closed || 0)).toBe(0)
  })
}

// Livewire 4.4 already sends the FIRST identifier of an action (`wire:click="cancel"`) to $wire even when it is an Alpine scope key;
// an identifier further along is not that, so `a(); cancel()` still ran the modal's own method with the old names.
test('a later call in a wire:click expression reaches the Livewire methods too', async ({ page }) => {
  await page.goto('/atom/e2e/modal-scope')

  const dialog = page.locator('dialog[x-data*="scope-modal"]')
  await page.locator('[data-open]').click()
  await expect(dialog).toBeVisible()

  await dialog.locator('[data-all]').click()

  await expect(page.locator('[data-cleaned]')).toHaveText('1')
  await expect(page.locator('[data-synced]')).toHaveText('1')
  await expect(page.locator('[data-cancelled]')).toHaveText('1')
  await page.waitForTimeout(300)
  await expect(dialog).toBeVisible()
  expect(await page.evaluate(() => window.__closed || 0)).toBe(0)
})
