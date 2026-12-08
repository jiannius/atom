import { test, expect } from '@playwright/test'

// Issue #314: a dialog open during a wire:navigate page swap was saved in Livewire's page snapshot with `open` still on the
// <dialog>, and Back restored it as a non-modal dialog drawn inside the page: it could not be closed and the page could not
// scroll. An open modal, command palette or lightbox now has `open` removed before the swap: not close(), which hands the focus
// back, and no `closed`, so that no host code runs while the page is being replaced. Removing `open` alone leaves a modal in the
// top layer with the page inert until the element leaves the document, so the specs also use the page after each swap.
// Fixture: tests/Fixtures/ModalNavigateFixture.php.

const base = '/atom/e2e/modal-navigate'

const leftOpen = [
  'dialog[open]',
  'dialog[data-open]',
  'dialog[data-atom-modal]',
  'dialog[data-atom-modal-slide]',
  'dialog[data-atom-modal-slide-left]',
  'dialog[data-atom-modal-slide-bottom]',
].join(', ')

let errors
let requests

test.beforeEach(async ({ page }) => {
  errors = []
  requests = { calls: [], pending: new Set() }

  page.on('pageerror', (e) => errors.push(e.message))
  page.on('console', (m) => m.type() === 'error' && errors.push(m.text()))

  page.on('request', (r) => {
    if (r.method() !== 'POST' || !r.url().endsWith('/update')) return

    requests.pending.add(r)

    for (const component of r.postDataJSON().components) {
      requests.calls.push(...component.calls.map((call) => call.method))
      requests.calls.push(...Object.keys(component.updates))
    }
  })
  page.on('requestfinished', (r) => requests.pending.delete(r))
  page.on('requestfailed', (r) => requests.pending.delete(r))

  // The document outlives a wire:navigate (only the body is swapped), so these count across the pages of one test.
  await page.addInitScript(() => {
    window.__closed = []
    window.__shut = []
    window.__fired = []
    window.__navigated = 0
    document.addEventListener('closed', (e) => window.__closed.push(e.detail))
    document.addEventListener('livewire:navigated', () => window.__navigated++)

    // which open dialogs had `open` taken off by a script (the browser's own close() does not come through here)
    const removeAttribute = Element.prototype.removeAttribute
    Element.prototype.removeAttribute = function (name) {
      if (name === 'open' && this instanceof HTMLDialogElement && this.hasAttribute('open')) {
        window.__shut.push(this.getAttribute('x-data')?.match(/name: '([^']+)'/)?.[1] ?? 'lightbox')
      }

      return removeAttribute.call(this, name)
    }

    // the `livewire:navigating` listeners the document holds right now
    const listening = new Set()
    const add = document.addEventListener.bind(document)
    const remove = document.removeEventListener.bind(document)
    document.addEventListener = (type, listener, options) => {
      if (type === 'livewire:navigating') {
        listening.add(listener)
        options?.signal?.addEventListener('abort', () => listening.delete(listener))
      }

      add(type, listener, options)
    }
    document.removeEventListener = (type, listener, options) => {
      if (type === 'livewire:navigating') listening.delete(listener)

      remove(type, listener, options)
    }
    window.__listening = () => listening.size
  })
})

test.afterEach(() => {
  expect(errors).toEqual([])
})

const open = async (page, path = '') => {
  await page.goto(base + path)
  await page.waitForFunction(() => window.__navigated > 0 && window.Alpine)
}

// Run something that swaps the page and wait for the swap; a full reload would reset the counter and time out here.
const navigate = async (page, action) => {
  const before = await page.evaluate(() => window.__navigated)

  await action()
  await page.waitForFunction((n) => window.__navigated > n, before)
}

const dialog = (page, name) => page.locator(`dialog[x-data*="'${name}'"]`)

const expectModal = async (locator) => {
  await expect(locator).toHaveAttribute('data-open', '')
  expect(await locator.evaluate((el) => el.matches(':modal'))).toBe(true)
}

const openModal = async (page, name) => {
  await page.locator(`[data-open="${name}"]`).click()
  await expectModal(dialog(page, name))
}

const closeModal = async (page, name) => {
  await dialog(page, name).getByRole('button', { name: 'Close' }).click()
  await expect(dialog(page, name)).not.toHaveAttribute('open')
}

const closed = (page) => page.evaluate(() => window.__closed)

const shut = (page) => page.evaluate(() => window.__shut)

// The page can be used: nothing is left in the top layer or inert, a real click reaches a control and typing lands in a field.
const expectUsable = async (page) => {
  await expect.poll(() => page.evaluate(() => document.querySelectorAll(':modal').length)).toBe(0)
  await expect(page.locator('[inert]')).toHaveCount(0)

  const behind = page.locator('[data-behind]')
  const clicks = Number(await behind.getAttribute('data-clicks'))

  await behind.click({ timeout: 3000 })
  await expect(behind).toHaveAttribute('data-clicks', String(clicks + 1))

  const field = page.locator('[data-behind-field]')
  const next = page.locator('[data-behind-next]')

  for (const input of [field, next]) await input.evaluate((el) => el.value = '')
  await field.focus()
  await page.keyboard.type('a')
  await page.keyboard.press('Tab')
  await page.keyboard.type('b')
  await expect(field).toHaveValue('a')
  await expect(next).toHaveValue('b')
}

const expectShut = async (page, name) => {
  await expect(page.locator(`[data-page="${name}"]`)).toBeVisible()
  await expect(page.locator(leftOpen)).toHaveCount(0)
  await expectUsable(page)
}

// Time for anything a close might have started to leave and come back.
const settle = async (page) => {
  await page.waitForTimeout(400)
  await expect.poll(() => requests.pending.size).toBe(0)
  await page.waitForTimeout(400)
}

for (const name of ['nav-plain', 'nav-slide', 'nav-left', 'nav-bottom']) {
  test(`${name}: a wire:navigate link inside the open modal, then Back and Forward`, async ({ page }) => {
    await open(page)
    await openModal(page, name)

    await navigate(page, () => dialog(page, name).locator('[data-go]').click())
    await expectShut(page, 'next')

    await navigate(page, () => page.goBack())
    await expectShut(page, 'start')

    await navigate(page, () => page.goForward())
    await expectShut(page, 'next')
    expect(await closed(page)).toEqual([])

    await navigate(page, () => page.goBack())
    await openModal(page, name)
    await closeModal(page, name)
    expect(await closed(page)).toEqual([name])
    await expectShut(page, 'start')
  })
}

test('browser Back and Forward pressed while a modal is open', async ({ page }) => {
  await open(page)
  await navigate(page, () => page.locator('[data-go-next]').click())
  await openModal(page, 'nav-next')

  await navigate(page, () => page.goBack())
  await expectShut(page, 'start')

  await openModal(page, 'nav-plain')

  await navigate(page, () => page.goForward())
  await expectShut(page, 'next')
  expect(await closed(page)).toEqual([])

  await openModal(page, 'nav-next')
  await closeModal(page, 'nav-next')

  await navigate(page, () => page.goBack())
  await expectShut(page, 'start')
  await openModal(page, 'nav-plain')
  await closeModal(page, 'nav-plain')
  expect(await closed(page)).toEqual(['nav-next', 'nav-plain'])
})

test('a modal on the destination page still opens and closes', async ({ page }) => {
  await open(page)
  await openModal(page, 'nav-plain')
  await navigate(page, () => dialog(page, 'nav-plain').locator('[data-go]').click())

  await openModal(page, 'nav-next')
  await closeModal(page, 'nav-next')

  expect(await closed(page)).toEqual(['nav-next'])
  await expectShut(page, 'next')
})

test('the button, Escape and the backdrop each fire closed once, also after navigating away and back', async ({ page }) => {
  const closeEveryWay = async () => {
    for (const close of [
      () => closeModal(page, 'nav-plain'),
      () => page.keyboard.press('Escape'),
      () => page.mouse.click(5, 5),
    ]) {
      const before = (await closed(page)).length

      await openModal(page, 'nav-plain')
      await close()
      await expect(dialog(page, 'nav-plain')).not.toHaveAttribute('open')
      await page.waitForTimeout(100)
      expect((await closed(page)).slice(before)).toEqual(['nav-plain'])
    }
  }

  await open(page)
  await closeEveryWay()

  await navigate(page, () => page.locator('[data-go-next]').click())
  await navigate(page, () => page.goBack())
  await closeEveryWay()
})

test('a modal that is not open is left alone by a navigation', async ({ page }) => {
  await open(page)

  await navigate(page, () => page.locator('[data-go-next]').click())
  await navigate(page, () => page.goBack())
  await navigate(page, () => page.goForward())

  await expectShut(page, 'next')
  expect(await closed(page)).toEqual([])
  expect(await shut(page)).toEqual([])
})

test('the listeners do not stack over repeated navigations', async ({ page }) => {
  const roundTrip = async () => {
    await navigate(page, () => page.locator('[data-go-next]').click())
    await navigate(page, () => page.goBack())
    await navigate(page, () => page.goForward())
    await navigate(page, () => page.locator('[data-go-start]').first().click())
  }
  const listening = () => page.evaluate(() => window.__listening())

  await open(page)
  await roundTrip()
  const before = await listening()

  for (let i = 0; i < 3; i++) await roundTrip()
  expect(await listening()).toBe(before)

  await openModal(page, 'nav-plain')
  await navigate(page, () => dialog(page, 'nav-plain').locator('[data-go]').click())
  expect(await shut(page)).toEqual(['nav-plain'])

  await navigate(page, () => page.goBack())
  expect(await listening()).toBe(before)
  expect(await closed(page)).toEqual([])
})

test('a modal inside @persist is shut once by each navigation', async ({ page }) => {
  await open(page)
  await navigate(page, () => page.locator('[data-go-next]').click())
  await navigate(page, () => page.locator('[data-go-start]').first().click())
  const listening = await page.evaluate(() => window.__listening())

  await openModal(page, 'nav-persisted')
  await navigate(page, () => dialog(page, 'nav-persisted').locator('[data-go]').click())
  await expectShut(page, 'next')
  expect(await shut(page)).toEqual(['nav-persisted'])

  await openModal(page, 'nav-persisted')
  await navigate(page, () => dialog(page, 'nav-persisted').locator('[data-go-start]').click())
  await expectShut(page, 'start')
  expect(await shut(page)).toEqual(['nav-persisted', 'nav-persisted'])

  await openModal(page, 'nav-persisted')
  await navigate(page, () => page.goBack())
  await expectShut(page, 'next')
  expect(await shut(page)).toEqual(['nav-persisted', 'nav-persisted', 'nav-persisted'])
  expect(await closed(page)).toEqual([])

  await navigate(page, () => page.locator('[data-go-start]').first().click())
  expect(await page.evaluate(() => window.__listening())).toBe(listening)

  await openModal(page, 'nav-persisted')
  await closeModal(page, 'nav-persisted')
  expect(await closed(page)).toEqual(['nav-persisted'])
})

// A host's close handler may do server work, redirect or run a script. None of it may happen because the page was left.
const handlers = [
  ['wired', 'wire:closed calling the server', async (page) => expect(page.locator('[data-closes]')).toHaveText('1')],
  ['redirect', 'wire:closed that redirects', async (page) => expect(page).toHaveURL(`${base}/plain?from=closed`)],
  ['script', 'wire:closed that runs $this->js()', async (page) => page.waitForFunction(() => window.__scripted === 1)],
]

for (const [path, label, ran] of handlers) {
  test(`${label}: nothing runs when the page is left, and the destination is untouched`, async ({ page }) => {
    // the control: a normal close does run it
    await open(page, `/${path}`)
    await openModal(page, 'nav-wired')
    await closeModal(page, 'nav-wired')
    await ran(page)
    await settle(page)

    await open(page, `/${path}`)
    requests.calls = []

    const untouched = async () => {
      await settle(page)
      await expectShut(page, 'next')
      await expect(page).toHaveURL(`${base}/next?task=keep`)
      await expect(page.locator('[data-task]')).toHaveText('keep')
      await expect(page.locator('[data-closes]')).toHaveText('0')
      expect(requests.calls).toEqual([])
      expect(await closed(page)).toEqual([])
      expect(await page.evaluate(() => [window.__scripted ?? 0, window.__nativeClose ?? 0])).toEqual([0, 0])
    }

    await openModal(page, 'nav-wired')
    await navigate(page, () => dialog(page, 'nav-wired').locator('[data-go]').click())
    await untouched()

    // and with Forward pressed while the modal is open
    await navigate(page, () => page.goBack())
    await expectShut(page, path)
    await openModal(page, 'nav-wired')
    await navigate(page, () => page.goForward())
    await untouched()
  })
}

const openTask = async (page) => {
  await page.locator('[data-open-task]').click()
  await expectModal(dialog(page, 'nav-task'))
  await expect(page).toHaveURL(`${base}/task?task=9`)
}

for (const [link, destination, name] of [
  ['data-go', `${base}/next?task=keep`, 'next'],
  ['data-go-bare', `${base}/next`, 'next'],
  ['data-go-plain', `${base}/plain?task=keep`, 'plain'],
]) {
  test(`closed clearing a #[Url] property: leaving from inside the modal for ${destination} leaves that URL alone`, async ({ page }) => {
    await open(page, '/task')
    await openTask(page)
    requests.calls = []

    await navigate(page, () => dialog(page, 'nav-task').locator(`[${link}]`).click())
    await settle(page)

    await expect(page).toHaveURL(destination)
    expect(requests.calls).toEqual([])
    expect(await closed(page)).toEqual([])
    await expectShut(page, name)
  })
}

test('closed clearing a #[Url] property: browser Back to a page with a task of its own leaves that URL alone', async ({ page }) => {
  await open(page, '/plain?task=keep')
  await navigate(page, () => page.locator('[data-go-task]').click())
  await openTask(page)
  requests.calls = []

  await navigate(page, () => page.goBack())
  await settle(page)

  await expect(page).toHaveURL(`${base}/plain?task=keep`)
  expect(requests.calls).toEqual([])
  expect(await closed(page)).toEqual([])
  await expectShut(page, 'plain')
})

test('Back to a modal driven by the URL: shut, with the task still picked, and it opens and closes again', async ({ page }) => {
  await open(page, '/task')
  await openTask(page)
  await navigate(page, () => dialog(page, 'nav-task').locator('[data-go]').click())
  requests.calls = []

  await navigate(page, () => page.goBack())
  await settle(page)

  await expectShut(page, 'task')
  await expect(page).toHaveURL(`${base}/task?task=9`)
  await expect(page.locator('[data-task]')).toHaveText('9')
  expect(await page.evaluate(() => window.Livewire.all()[0].$wire.task)).toBe('9')
  expect(requests.calls).toEqual([])

  await openTask(page)
  await closeModal(page, 'nav-task')
  expect(await closed(page)).toEqual(['nav-task'])
  await expect(page.locator('[data-task]')).toHaveText('')
  await expect(page).toHaveURL(`${base}/task?task=`)
})

const palette = (page) => dialog(page, 'nav-command')

const openPalette = async (page) => {
  await page.locator('[data-open-command]').click()
  await expectModal(palette(page))
}

const expectFreshPalette = async (page) => {
  await openPalette(page)
  await expect(palette(page).locator('[data-atom-command-search]')).toHaveValue('')
  await expect(palette(page).locator('[data-atom-command-item]:visible')).toHaveCount(3)
  await expect(palette(page).locator('[data-atom-command-item][data-active]')).toHaveText(/Go to next/)
  await page.keyboard.press('Escape')
  await expect(palette(page)).not.toHaveAttribute('open')
}

test('command palette: following a filtered wire:navigate item, then Back', async ({ page }) => {
  await open(page, '/dialogs')
  await openPalette(page)
  await palette(page).locator('[data-atom-command-search]').fill('go')
  await expect(palette(page).locator('[data-atom-command-item]:visible')).toHaveCount(1)

  await navigate(page, () => page.keyboard.press('Enter'))
  await expectShut(page, 'next')

  await navigate(page, () => page.goBack())
  await expectShut(page, 'dialogs')
  await expectFreshPalette(page)
})

test('command palette: browser Back and Forward pressed while it is open', async ({ page }) => {
  await open(page, '/next')
  await navigate(page, () => page.evaluate((url) => window.Livewire.navigate(url), `${base}/dialogs`))
  await openPalette(page)

  await navigate(page, () => page.goBack())
  await expectShut(page, 'next')

  await navigate(page, () => page.goForward())
  await expectShut(page, 'dialogs')
  await expectFreshPalette(page)
})

test('lightbox: browser Back and Forward pressed while it is open', async ({ page }) => {
  const lightbox = page.locator('dialog[data-atom-lightbox]')
  const openLightbox = async () => {
    await page.locator('img[alt="two"][data-lightbox-url]').click()
    await expectModal(lightbox)
    await expect(lightbox.locator('img')).toHaveCount(2)
  }

  await open(page, '/next')
  await navigate(page, () => page.evaluate((url) => window.Livewire.navigate(url), `${base}/dialogs`))
  await openLightbox()

  await navigate(page, () => page.goBack())
  await expectShut(page, 'next')

  await navigate(page, () => page.goForward())
  await expectShut(page, 'dialogs')

  await openLightbox()
  await lightbox.getByRole('button', { name: 'Close' }).click()
  await expect(lightbox).not.toHaveAttribute('open')
  await expectShut(page, 'dialogs')
})

// What is open when the page is left. Each is then used on the destination: `open` is gone before the swap, but only the element
// leaving the document takes it out of the top layer, a persisted one included.
const openLightbox = async (page) => {
  await page.locator('img[alt="two"][data-lightbox-url]').click()
  await expectModal(page.locator('dialog[data-atom-lightbox]'))
}

const openPersistedPalette = async (page) => {
  await page.locator('[data-open="nav-persisted-command"]').click()
  await expectModal(dialog(page, 'nav-persisted-command'))
}

// The next modal opened is a true modal with the focus in it, closes on Escape with `closed` once, and gives the page back.
const expectNextModalWorks = async (page) => {
  const before = (await closed(page)).length

  await openModal(page, 'nav-after')
  await expect.poll(() => page.evaluate(() => !!document.activeElement?.closest('dialog:modal'))).toBe(true)
  await page.locator('[data-after-field]').click()
  await page.keyboard.type('in')
  await expect(page.locator('[data-after-field]')).toHaveValue('in')

  await page.keyboard.press('Escape')
  await expect(dialog(page, 'nav-after')).not.toHaveAttribute('open')
  await page.waitForTimeout(100)
  expect((await closed(page)).slice(before)).toEqual(['nav-after'])
  await expectUsable(page)
}

for (const [label, source, openIt] of [
  ['an open modal', '', (page) => openModal(page, 'nav-plain')],
  ['the command palette', '/dialogs', openPalette],
  ['the lightbox', '/dialogs', openLightbox],
  ['a modal inside @persist', '', (page) => openModal(page, 'nav-persisted')],
  ['a palette inside @persist', '', openPersistedPalette],
]) {
  test(`${label}: the destination takes clicks and typing, and so does the page Back restores`, async ({ page }) => {
    await open(page, source)
    await openIt(page)
    await navigate(page, () => page.evaluate((url) => window.Livewire.navigate(url), `${base}/next`))

    await expectShut(page, 'next')
    await expectNextModalWorks(page)

    await navigate(page, () => page.goBack())
    await expectShut(page, source.slice(1) || 'start')
    await expectNextModalWorks(page)
  })
}

test('a modal and a palette inside @persist open as true modals again and close as usual', async ({ page }) => {
  await open(page)
  await openModal(page, 'nav-persisted')
  await navigate(page, () => dialog(page, 'nav-persisted').locator('[data-go]').click())

  await openModal(page, 'nav-persisted')
  await closeModal(page, 'nav-persisted')
  expect(await closed(page)).toEqual(['nav-persisted'])
  await expectShut(page, 'next')

  await openPersistedPalette(page)
  await navigate(page, () => page.goBack())
  await expectShut(page, 'start')

  await openPersistedPalette(page)
  await expect(dialog(page, 'nav-persisted-command').locator('[data-atom-command-search]')).toBeFocused()
  await page.keyboard.press('Escape')
  await expect(dialog(page, 'nav-persisted-command')).not.toHaveAttribute('open')
  await expectUsable(page)
})

// A field that has the focus when the page is left must not hear of it: close() would hand the focus back to the opener, and
// the field's blur and change handlers would run, and send requests, while the page is being replaced.
const openFields = async (page, name, field) => {
  await openModal(page, name)
  await dialog(page, name).locator(`[data-${field}]`).click()
  await page.keyboard.type('typed')
  await expect(dialog(page, name).locator(`[data-${field}]`)).toBeFocused()
  await settle(page)
  requests.calls = []
  await page.evaluate(() => window.__fired = [])
}

const ways = [
  ['browser Back', (page) => page.goBack(), `${base}/next`],
  ['Livewire.navigate()', (page) => page.evaluate((url) => window.Livewire.navigate(url), `${base}/next?task=keep`), `${base}/next?task=keep`],
]

for (const field of ['change', 'blur']) {
  for (const [way, leave, destination] of ways) {
    test(`a focused ${field} field in the modal: ${way} runs none of its handlers`, async ({ page }) => {
      await open(page, '/next')
      await navigate(page, () => page.evaluate((url) => window.Livewire.navigate(url), `${base}/fields`))
      await openFields(page, 'nav-fields', field)

      await navigate(page, () => leave(page))
      await settle(page)

      await expect(page).toHaveURL(destination)
      expect(requests.calls).toEqual([])
      expect(await page.evaluate(() => window.__fired)).toEqual([])
      expect(await closed(page)).toEqual([])
      await expectShut(page, 'next')
    })
  }
}

for (const [label, name, source] of [['', 'nav-fields', 'fields'], [' inside @persist', 'nav-held', 'held']]) {
  test(`an error toast raised in a modal${label} does not get stuck when the page is left`, async ({ page }) => {
    test.setTimeout(45000)
    const toast = page.locator('[data-atom-toast]')
    const raise = async () => {
      await openModal(page, name)
      await dialog(page, name).locator('[data-save]').click()
      await expect(toast).toContainText('Required is required.')
      await expect(toast).toBeVisible()
    }

    await open(page, source === 'held' ? '/landing' : '/next')
    await navigate(page, () => page.evaluate((url) => window.Livewire.navigate(url), `${base}/${source}`))
    await raise()

    await navigate(page, () => page.goBack())
    await expect(toast).toBeHidden({ timeout: 9000 })
    await expectShut(page, source === 'held' ? 'landing' : 'next')

    await navigate(page, () => page.goForward())
    await expect(toast).toBeHidden()

    // and the next one still closes with its modal
    await raise()
    await page.keyboard.press('Escape')
    await expect(dialog(page, name)).not.toHaveAttribute('open')
    await expect(toast).toBeHidden({ timeout: 3000 })
  })
}

// The confirm dialog is an <atom:modal>, so a gated action left unanswered goes with the page, and the gate's wait for
// `closed` (to put the focus back on the menu's trigger) must go with it.
const askFromMenu = async (page) => {
  await page.getByTestId('more').click()
  await page.getByTestId('gated').click()
  await expectModal(dialog(page, 'atom-confirm'))
}

const acted = (page) => page.evaluate(() => window.__acted ?? 0)

test('a gated confirm left open across a navigation is dropped, and the next one accepts and cancels', async ({ page }) => {
  await open(page)
  await navigate(page, () => page.locator('[data-go-next]').click())
  await askFromMenu(page)

  await navigate(page, () => page.goBack())
  await expectShut(page, 'start')
  expect(await closed(page)).toEqual([])
  expect(await acted(page)).toBe(0)

  await askFromMenu(page)
  await dialog(page, 'atom-confirm').getByRole('button', { name: 'Cancel' }).click()
  await expect(dialog(page, 'atom-confirm')).not.toHaveAttribute('open')
  await expect(page.getByTestId('more')).toBeFocused()
  expect(await acted(page)).toBe(0)

  await askFromMenu(page)
  await dialog(page, 'atom-confirm').locator('button[type="submit"]').click()
  await expect(dialog(page, 'atom-confirm')).not.toHaveAttribute('open')
  await expect.poll(() => acted(page)).toBe(1)
  expect(await closed(page)).toEqual(['atom-confirm', 'atom-confirm'])
})

test('a gated confirm left open across a navigation leaves no focus return behind', async ({ page }) => {
  await open(page)
  await navigate(page, () => page.locator('[data-go-next]').click())
  await askFromMenu(page)
  await navigate(page, () => page.goBack())

  // a confirm that is not the gate's, asked with the focus nowhere: nothing should move it to the old menu's trigger
  await page.evaluate(() => {
    document.activeElement?.blur()
    window.atom.confirm({ heading: 'Something else?' }).catch(() => {})
  })
  await expectModal(dialog(page, 'atom-confirm'))
  await dialog(page, 'atom-confirm').getByRole('button', { name: 'Cancel' }).click()
  await expect(dialog(page, 'atom-confirm')).not.toHaveAttribute('open')
  await page.waitForTimeout(300)

  await expect(page.getByTestId('more')).not.toBeFocused()
  expect(await acted(page)).toBe(0)
})

// The sidebar shell's drawer makes the page inert and lifts that while a modal is open over it (helpers/modal-layer.js),
// which watches the `open` attribute: taking it off on the way out must not leave the next page inert.
test('a modal open over the shell drawer: the next page is not left inert', async ({ page }) => {
  const url = (name) => `/atom/e2e/shell-collapse/${name}?tw=latest&layers=1`
  const expectPage = async (name) => {
    await expect(page.locator(`[data-fixture-page="${name}"]`)).toBeVisible()
    await expect(page.locator(leftOpen)).toHaveCount(0)
    await expect.poll(() => page.evaluate(() => document.querySelectorAll(':modal').length)).toBe(0)
    await expect(page.locator('[data-atom-main][inert]')).toHaveCount(0)

    await page.locator('[data-field]').click({ timeout: 3000 })
    await page.keyboard.type('ok')
    await expect(page.locator('[data-field]')).toHaveValue(/ok/)
  }

  await page.setViewportSize({ width: 390, height: 800 })
  expect((await page.request.get('/atom/e2e/consumer-css/latest')).status(), 'run `node tests/consumer/build.mjs` first').toBe(200)
  await page.goto(url('one'))
  await page.waitForFunction(() => window.__navigated > 0 && window.Alpine)

  await page.locator('[data-atom-sidebar-toggle]').click()
  await expect(page.locator('[data-atom-main]')).toHaveAttribute('inert', '')
  await page.evaluate(() => window.atom.modal('collapse-modal').show())
  await expectModal(dialog(page, 'collapse-modal'))

  await navigate(page, () => page.evaluate((to) => window.Livewire.navigate(to), url('two')))
  await expectPage('two')

  await navigate(page, () => page.goBack())
  await expectPage('one')
  expect(await closed(page)).toEqual([])
})
