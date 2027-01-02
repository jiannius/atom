import { test, expect } from '@playwright/test'

// Where the focus lands when a modal opens (#337). showModal() focuses the first control; when that is a button or a link, the
// Enter that opened the modal, pressed again, ran it. Fixture: resources/views/e2e/modal-focus.blade.php.

const dialog = (page, name) => page.locator(`dialog[x-data*="'${name}'"]`)
const ran = (page) => page.evaluate(() => window.ran || 0)

const open = async (page, name) => {
  await page.goto('/atom/e2e/modal-focus')
  await page.waitForFunction(() => window.Alpine !== undefined && window.Livewire !== undefined)
  await page.locator(`#open-${name}`).focus()
  await page.keyboard.press('Enter')
  await expect(page.locator('dialog[open]')).toHaveCount(1)
}

for (const name of ['actions', 'slide']) {
  test(`${name}: a second Enter runs nothing when an action comes first`, async ({ page }) => {
    await open(page, name)

    await expect(dialog(page, name)).toBeFocused()
    await page.keyboard.press('Enter')

    expect(await ran(page)).toBe(0)
    await expect(dialog(page, name)).toBeVisible()
    // the dialog is the focus, not a control: no ring round the whole panel
    await expect(dialog(page, name)).toHaveCSS('outline-style', 'none')

    // the next Tab is the first action
    await page.keyboard.press('Tab')
    await expect(dialog(page, name).locator('button[data-atom-button]')).toBeFocused()
  })
}

test('a link that comes first is not focused either', async ({ page }) => {
  await open(page, 'link')

  await expect(dialog(page, 'link')).toBeFocused()
  await page.keyboard.press('Enter')
  expect(await ran(page)).toBe(0)
})

test('a modal with only its close button does not focus it, so a second Enter keeps it open', async ({ page }) => {
  await open(page, 'text')

  await expect(dialog(page, 'text')).toBeFocused()
  await page.keyboard.press('Enter')
  await expect(dialog(page, 'text')).toHaveAttribute('open', '')

  await page.keyboard.press('Escape')
  await expect(page.locator('dialog[open]')).toHaveCount(0)
  await expect(page.locator('#open-text')).toBeFocused()
})

test('a form field that comes first keeps the focus', async ({ page }) => {
  await open(page, 'field')
  await expect(page.locator('#first-field')).toBeFocused()
})

test('a custom select that comes first keeps the focus', async ({ page }) => {
  await open(page, 'combobox')
  await expect(dialog(page, 'combobox').locator('[data-atom-select-combobox]')).toBeFocused()
})

for (const name of ['searchable', 'filter']) {
  test(`a ${name === 'filter' ? 'searchable filter' : 'searchable select'} that comes first keeps the focus`, async ({ page }) => {
    await open(page, name)
    await expect(dialog(page, name).locator('button[aria-haspopup="listbox"]')).toBeFocused()
  })
}

test('a table row with an href is a link, and is not focused either', async ({ page }) => {
  await open(page, 'row')

  await expect(dialog(page, 'row')).toBeFocused()
  await page.keyboard.press('Enter')
  expect(page.url()).not.toContain('#first-row')
})

test('an explicit autofocus keeps the focus, on a button too', async ({ page }) => {
  await open(page, 'autofocus')
  await expect(page.locator('#wanted')).toBeFocused()
})

test('an alert still opens on OK, and Enter dismisses it', async ({ page }) => {
  await open(page, 'alert')

  await expect(dialog(page, 'atom-alert').locator('button[data-atom-button]')).toBeFocused()
  await page.keyboard.press('Enter')
  await expect(page.locator('dialog[open]')).toHaveCount(0)
  expect(await ran(page)).toBe(1)
})

test('a confirm still opens on Cancel', async ({ page }) => {
  await open(page, 'confirm')

  await expect(dialog(page, 'atom-confirm').locator('button[data-atom-button]').first()).toBeFocused()
  await page.keyboard.press('Enter')
  await expect(page.locator('dialog[open]')).toHaveCount(0)
  expect(await ran(page)).toBe(0)
})
