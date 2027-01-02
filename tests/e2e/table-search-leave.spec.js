import { test, expect } from '@playwright/test'

// Leaving a bound <atom:table.search> applies what was typed, as Enter does, so the chip and the rows never disagree.
// Same fixture as table-search-chip.spec.js (tests/Fixtures/TableSearchChipFixture.php).

const box = page => page.locator('[data-atom-table-search] input')
const rows = page => page.locator('[data-atom-table-row]')
const chips = page => page.locator('[data-atom-table-filter-chip]')
const searchChip = page => chips(page).filter({ hasText: 'Search fruit' })

// Opens the fixture and records, from then on, every Livewire update request, every `table-filter:changed` and every
// console or page error.
async function open (page, url = '/atom/e2e/table-search-chip') {
  const seen = { requests: [], errors: [] }
  page.on('pageerror', error => seen.errors.push(error.message))
  page.on('console', message => message.type() === 'error' && seen.errors.push(message.text()))

  await page.goto(url)
  await page.waitForLoadState('networkidle')

  page.on('request', request => {
    if (request.method() === 'POST' && new URL(request.url()).pathname.endsWith('/update')) {
      seen.requests.push(request.postDataJSON().components[0])
    }
  })
  await page.evaluate(() => {
    window.__changed = 0
    window.addEventListener('table-filter:changed', () => window.__changed++)
  })
  seen.changed = () => page.evaluate(() => window.__changed)

  return seen
}

const clickAway = page => page.locator('body').click({ position: { x: 5, y: 400 } })

// Give a (wrongly) sent request or a late watch time to happen before counting.
async function settle (page) {
  await page.waitForTimeout(700)
  await page.waitForLoadState('networkidle')
}

async function type (page, term) {
  await box(page).click()
  await box(page).fill(term)
}

async function enter (page, term) {
  await type(page, term)
  await box(page).press('Enter')
}

for (const [how, leave] of [['clicking elsewhere', clickAway], ['tabbing out', page => box(page).press('Tab')]]) {
  test(`leaving the box by ${how} applies the search`, async ({ page }) => {
    const seen = await open(page)

    await type(page, 'ap')
    await leave(page)

    await expect(rows(page)).toHaveCount(2)
    await expect(searchChip(page)).toContainText('ap')
    await settle(page)
    expect(seen.requests).toHaveLength(1)
    expect(seen.requests[0].updates).toEqual({ search: 'ap' })
    expect(await seen.changed()).toBe(1)
    expect(seen.errors).toEqual([])
  })
}

test('leaving the box with the text unchanged sends nothing', async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?search=ap')

  // in and out without typing
  await box(page).click()
  await clickAway(page)
  // typed and then put back as it was
  await box(page).click()
  await box(page).press('End')
  await box(page).press('p')
  await box(page).press('Backspace')
  await clickAway(page)
  await settle(page)

  expect(seen.requests).toHaveLength(0)
  expect(await seen.changed()).toBe(0)
  await expect(searchChip(page)).toContainText('ap')
  await expect(rows(page)).toHaveCount(2)
  expect(seen.errors).toEqual([])
})

test('emptying the box and leaving clears the search', async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?search=ap')

  await type(page, '')
  await clickAway(page)

  await expect(rows(page)).toHaveCount(6)
  await expect(chips(page)).toHaveCount(0)
  await settle(page)
  expect(seen.requests).toHaveLength(1)
  expect(seen.errors).toEqual([])
})

test("emptying with the input's clear button and leaving clears the search", async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?mode=clearable')

  await enter(page, 'ap')
  await expect(rows(page)).toHaveCount(2)
  await page.getByRole('button', { name: 'Clear', exact: true }).click()
  await expect(box(page)).toBeFocused()
  await settle(page)

  // the box is still being edited: the chip goes on saying what the rows are filtered by
  await expect(searchChip(page)).toContainText('ap')
  await expect(rows(page)).toHaveCount(2)
  expect(seen.requests).toHaveLength(1)

  await clickAway(page)

  await expect(rows(page)).toHaveCount(6)
  await expect(chips(page)).toHaveCount(0)
  await settle(page)
  expect(seen.requests).toHaveLength(2)
  expect(seen.errors).toEqual([])
})

test('Enter sends one refresh, and leaving afterwards sends none', async ({ page }) => {
  const seen = await open(page)

  await enter(page, 'ap')
  await expect(rows(page)).toHaveCount(2)
  await settle(page)
  expect(seen.requests).toHaveLength(1)
  expect(await seen.changed()).toBe(1)

  await clickAway(page)
  await settle(page)
  expect(seen.requests).toHaveLength(1)
  expect(await seen.changed()).toBe(1)
  expect(seen.errors).toEqual([])
})

test('leaving a .live search sends no extra refresh', async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip-live')

  await box(page).click()
  await box(page).pressSequentially('ap')
  await expect(rows(page)).toHaveCount(2)
  await settle(page)
  const sent = seen.requests.length

  await clickAway(page)
  await settle(page)

  expect(seen.requests).toHaveLength(sent)
  expect(seen.errors).toEqual([])
})

test("leaving a .lazy search sends one request, Livewire's own and the refresh together", async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?mode=lazy')

  await type(page, 'ap')
  await clickAway(page)

  await expect(rows(page)).toHaveCount(2)
  await expect(searchChip(page)).toContainText('ap')
  await settle(page)
  expect(seen.requests).toHaveLength(1)
  expect(seen.errors).toEqual([])
})

test('leaving a .lazy search tells the table its filters changed', async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?mode=lazy')

  await type(page, 'ap')
  await clickAway(page)
  await settle(page)

  expect(await seen.changed()).toBe(1)
})

for (const mode of ['blur', 'enter', 'live-enter']) {
  test(`leaving a .${mode.replace('-', '.')} search applies it`, async ({ page }) => {
    const seen = await open(page, `/atom/e2e/table-search-chip?mode=${mode}`)

    await type(page, 'ap')
    await clickAway(page)

    await expect(rows(page)).toHaveCount(2)
    await expect(searchChip(page)).toContainText('ap')
    await settle(page)
    expect(seen.requests).toHaveLength(1)
    expect(seen.errors).toEqual([])
  })

  // these models never take a clear from the box on their own
  test(`the search chip's x unfilters a .${mode.replace('-', '.')} search`, async ({ page }) => {
    const seen = await open(page, `/atom/e2e/table-search-chip?mode=${mode}`)

    await enter(page, 'ap')
    await expect(rows(page)).toHaveCount(2)
    await searchChip(page).getByRole('button').click()

    await expect(rows(page)).toHaveCount(6)
    await expect(chips(page)).toHaveCount(0)
    expect(seen.errors).toEqual([])
  })
}

test('Enter on a .blur search sends what the box holds', async ({ page }) => {
  await open(page, '/atom/e2e/table-search-chip?mode=blur')

  await enter(page, 'ap')

  await expect(rows(page)).toHaveCount(2)
})

test('a .trim search keeps its trimmed value', async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?mode=trim')

  // a key at a time: the box keeps the trailing space the model drops (fill() would not)
  await box(page).click()
  await box(page).pressSequentially('ap ')
  await box(page).press('Enter')

  await expect(rows(page)).toHaveCount(2)
  await settle(page)
  expect(seen.requests).toHaveLength(1)
  expect(seen.requests[0].updates).toEqual({ search: 'ap' })
})

test("the input's clear button discards unapplied text without sending it", async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?mode=clearable')

  await type(page, 'ap')
  await page.getByRole('button', { name: 'Clear', exact: true }).click()
  await expect(box(page)).toBeFocused()
  await clickAway(page)
  await settle(page)

  expect(seen.requests).toHaveLength(0)
  expect(await seen.changed()).toBe(0)
  await expect(chips(page)).toHaveCount(0)
  await expect(rows(page)).toHaveCount(6)
})

test("Enter on the search chip's x sends one refresh", async ({ page }) => {
  const seen = await open(page)

  await enter(page, 'ap')
  await expect(rows(page)).toHaveCount(2)
  await settle(page)
  const sent = seen.requests.length

  await searchChip(page).getByRole('button').focus()
  // held long enough for the focus to be back in the box before the key comes up
  await page.keyboard.press('Enter', { delay: 200 })

  await expect(rows(page)).toHaveCount(6)
  await expect(box(page)).toBeFocused()
  await settle(page)
  expect(seen.requests).toHaveLength(sent + 1)
  expect(await seen.changed()).toBe(2)
})

test('Enter on a .lazy search sends one request, and leaving afterwards sends none', async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?mode=lazy')

  await enter(page, 'ap')
  await expect(rows(page)).toHaveCount(2)
  await clickAway(page)
  await settle(page)

  expect(seen.requests).toHaveLength(1)
  expect(seen.errors).toEqual([])
})

for (const focused of [false, true]) {
  test(`a value the host set ${focused ? 'while the box has focus' : 'from its own button'} counts as applied`, async ({ page }) => {
    const seen = await open(page)

    await enter(page, 'ap')
    await expect(rows(page)).toHaveCount(2)

    if (focused) {
      await page.evaluate(() => window.Livewire.all()[0].$wire.resetSearch())
    } else {
      await page.locator('[data-reset-search]').click()
    }

    await expect(box(page)).toHaveValue('')
    await expect(rows(page)).toHaveCount(6)
    await settle(page)
    await expect(chips(page)).toHaveCount(0)
    const sent = seen.requests.length

    await box(page).click()
    await clickAway(page)
    await settle(page)

    expect(seen.requests).toHaveLength(sent)
    expect(seen.errors).toEqual([])
  })
}

for (const [what, url] of [['below', '/atom/e2e/table-search-chip'], ['inline', '/atom/e2e/table-search-chip?mode=inline']]) {
  test(`the search chip's x (${what} chips) throws nothing, puts focus back and counts as applied`, async ({ page }) => {
    const seen = await open(page, url)

    await enter(page, 'ap')
    await expect(rows(page)).toHaveCount(2)

    await searchChip(page).getByRole('button').click()

    await expect(rows(page)).toHaveCount(6)
    await expect(chips(page)).toHaveCount(0)
    // the chip is gone, so the focus goes back to the control it stood for
    await expect(box(page)).toBeFocused()
    await settle(page)
    const sent = seen.requests.length

    await clickAway(page)
    await settle(page)

    expect(seen.requests).toHaveLength(sent)
    expect(seen.errors).toEqual([])
  })
}

test("a select filter chip's x throws nothing either", async ({ page }) => {
  const seen = await open(page)

  await page.locator('[data-atom-table-filters]').getByRole('combobox', { name: 'Status' }).click()
  await page.locator('[data-atom-option]').filter({ hasText: 'Fresh' }).first().click()
  await expect(rows(page)).toHaveCount(3)

  await chips(page).filter({ hasText: 'Fresh' }).getByRole('button').click()

  await expect(rows(page)).toHaveCount(6)
  await settle(page)
  expect(seen.errors).toEqual([])
})

test('Clear all counts as applied', async ({ page }) => {
  const seen = await open(page)

  await enter(page, 'ap')
  await expect(rows(page)).toHaveCount(2)
  await page.getByRole('button', { name: /Clear all/i }).click()
  await expect(rows(page)).toHaveCount(6)
  await settle(page)
  const sent = seen.requests.length

  await box(page).click()
  await clickAway(page)
  await settle(page)

  expect(seen.requests).toHaveLength(sent)
  expect(seen.errors).toEqual([])
})

test('focus that has not left the box applies nothing', async ({ page }) => {
  const seen = await open(page)

  await type(page, 'ap')
  // what a browser sends when the window itself loses focus: the box is still the focused element
  await box(page).dispatchEvent('focusout')
  await settle(page)

  expect(seen.requests).toHaveLength(0)
  await expect(chips(page)).toHaveCount(0)
})

test('a search with no binding still refreshes on Enter only', async ({ page }) => {
  const seen = await open(page, '/atom/e2e/table-search-chip?mode=unbound')

  await type(page, 'ap')
  await clickAway(page)
  await settle(page)
  expect(seen.requests).toHaveLength(0)

  await box(page).press('Enter')
  await settle(page)
  expect(seen.requests).toHaveLength(1)
  await expect(chips(page)).toHaveCount(0)
  expect(seen.errors).toEqual([])
})
