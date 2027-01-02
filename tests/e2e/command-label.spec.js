import { test, expect } from '@playwright/test'

// The palette filters on each item's `data-label`, which was escaped twice (#341). Fixture: resources/views/e2e/command-label.blade.php.

for (const [typed, found] of [["tom's", "Tom's garage"], ['& co', 'Smith & co']]) {
  test(`typing ${typed} finds the item`, async ({ page }) => {
    await page.goto('/atom/e2e/command-label')
    await page.waitForFunction(() => window.Alpine !== undefined)
    await page.keyboard.press('Meta+k')

    const palette = page.locator('dialog[data-atom-command]')
    await expect(palette.locator('[data-atom-command-search]')).toBeFocused()
    await page.keyboard.type(typed)

    await expect(palette.locator('[data-atom-command-item]:not([hidden])')).toHaveText(found)
    await expect(palette.locator('[data-atom-command-empty]')).toBeHidden()
  })
}
