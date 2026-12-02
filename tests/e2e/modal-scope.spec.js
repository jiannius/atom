import { test, expect } from '@playwright/test'

// Issue #307: a bare `wire:click="cancel"` inside <atom:modal> ran the modal's own Alpine method of that name instead of the
// component's Livewire method, because Livewire leaves an identifier alone when it is a key of an enclosing Alpine scope.
// The modal's internals must not share a name with a method a host is likely to have.
// Fixture: tests/Fixtures/ModalScopeFixture.php.

const methods = [
  ['cancel', 'cancel', 'data-cancelled'],
  ['cleanUp', 'clean-up', 'data-cleaned'],
  ['closedNatively', 'closed-natively', 'data-synced'],
]

const openModal = async (page) => {
  await page.goto('/atom/e2e/modal-scope')

  const dialog = page.locator('dialog[x-data*="scope-modal"]')
  await page.locator('[data-open]').click()
  await expect(dialog).toBeVisible()
  await expect(dialog).toHaveAttribute('data-open', '')

  return dialog
}

const expectStillOpen = async (page, dialog) => {
  await page.waitForTimeout(300)
  await expect(dialog).toBeVisible()
  await expect(dialog).toHaveAttribute('data-open', '')
  expect(await page.evaluate(() => window.__closed || 0)).toBe(0)
}

// Livewire 4.4 sends the FIRST identifier of an action (`wire:click="cancel"`) to $wire even when it is an Alpine scope key, so
// with the old names these only fail on Livewire before 4.4. The tests below are the ones that guard the current release.
for (const [method, slug, counter] of methods) {
  test(`wire:click="${method}" inside a modal calls the Livewire method and leaves the modal open`, async ({ page }) => {
    const dialog = await openModal(page)

    await dialog.locator(`[data-${slug}]`).click()

    await expect(page.locator(`[${counter}]`)).toHaveText('1')
    await expectStillOpen(page, dialog)
  })
}

// `$refresh` takes the exempt first slot, so the name after it is read as a scope key if the modal has one of that name.
for (const [method, slug, counter] of methods) {
  test(`wire:click="$refresh; ${method}()" inside a modal calls the Livewire method and leaves the modal open`, async ({ page }) => {
    const dialog = await openModal(page)

    await dialog.locator(`[data-${slug}-later]`).click()

    await expect(page.locator(`[${counter}]`)).toHaveText('1')
    await expectStillOpen(page, dialog)
  })
}
