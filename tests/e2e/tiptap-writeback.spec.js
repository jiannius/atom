import { test, expect } from '@playwright/test'

// A save that is still in flight when the user keeps typing. The server's answer is the document as it was
// when the request left, and a host that writes the converted value back to the property (to swap the
// temporary image URLs for the stored ones) hands it to the editor, which used to replace its whole document
// with it: whatever was typed meanwhile was lost or moved. Fixture: tests/Fixtures/EditorWritebackFixture.php,
// whose save() runs the value through AsTiptapContent and writes it back. Livewire's update response is held
// with page.route, as a slow network would.

const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64')
const STORED = '/atom/e2e/editor-writeback/stored.png'
const HOLD = 3000

// the factory behind the editor on the page
const editorOf = (page, n = 0) => page.locator('[x-data*="tiptap("]').nth(n)
const content = (page, n = 0) => page.locator('.editor-content').nth(n)

const open = async (page) => {
  await page.goto('/atom/e2e/editor-writeback')
  await expect(content(page)).toBeVisible({ timeout: 15000 })
}

// run in the page: the editor's document, and where the caret is (the paragraph's text before it)
const state = (page, n = 0) => editorOf(page, n).evaluate((el) => {
  const ed = el._x_dataStack[0].editor()
  const { $from } = ed.state.selection
  return {
    doc: ed.getJSON(),
    before: $from.parent.textContent.slice(0, $from.parentOffset),
    paragraph: $from.parent.textContent,
  }
})

// focus() takes the focus on the next frame, so wait for it before typing
const caretToEnd = async (page, n = 0) => {
  await editorOf(page, n).evaluate((el) => el._x_dataStack[0].editor().commands.focus('end'))
  await expect.poll(() => editorOf(page, n).evaluate((el) => el._x_dataStack[0].editor().isFocused)).toBe(true)
}

// hold the next Livewire update response for HOLD ms (the request itself reaches the server at once), or, with
// `fail`, answer it with a 500 after that time and never let it reach the server
const holdNextUpdate = async (page, { fail = false } = {}) => {
  let held = false
  await page.route(/\/livewire[^/]*\/update/, async (route) => {
    if (held) return route.continue()
    held = true
    if (fail) {
      await new Promise((resolve) => setTimeout(resolve, HOLD))
      return route.fulfill({ status: 500, contentType: 'text/html', body: '<p>Server Error</p>' })
    }
    const response = await route.fetch()
    await new Promise((resolve) => setTimeout(resolve, HOLD))
    await route.fulfill({ response })
  })
}

const upload = async (page) => {
  await page.locator('input[type=file]').first().setInputFiles({ name: 'photo.png', mimeType: 'image/png', buffer: PNG })
  await expect(content(page).locator('img')).toHaveAttribute('src', /preview-file/, { timeout: 15000 })
}

const saved = (page) => page.locator('[data-saved]')
const savedExtra = (page) => page.locator('[data-saved-extra]')

// the text of every paragraph of a stored document
const textsOf = (doc) => doc.content.filter((node) => node.type === 'paragraph').map((node) => (node.content ?? []).map((leaf) => leaf.text).join(''))

test.describe('a save that is still in flight', () => {
  test('keeps what is typed after an image, and takes over the stored image URL', async ({ page }) => {
    await open(page)

    await content(page).click()
    await page.keyboard.type('intro')
    await upload(page)
    await caretToEnd(page)
    await page.keyboard.type('tail')

    await holdNextUpdate(page)
    const intro = await content(page).locator('p').first().elementHandle()

    await page.locator('[data-save]').click()
    await caretToEnd(page)
    await page.keyboard.type(' quick', { delay: 80 })

    // the held response is not there yet, and the editor has the text it is typed
    await expect(saved(page)).toHaveText('')
    expect((await state(page)).paragraph).toBe('tail quick')

    // the response arrives: the stored URL is on the image, and the text is where it was typed
    await expect(content(page).locator('img')).toHaveAttribute('src', STORED, { timeout: 15000 })
    const after = await state(page)
    expect(after.paragraph).toBe('tail quick')
    expect(after.before).toBe('tail quick')
    expect(after.doc.content.map((node) => node.type)).toEqual(['paragraph', 'image', 'paragraph'])
    expect(await intro.evaluate((el) => el.isConnected)).toBe(true)

    // the next save carries the text typed meanwhile and the stored URL, with nothing typed since the response
    await page.locator('[data-save]').click()
    await expect(page.locator('[data-saves]')).toHaveText('2')
    expect(textsOf(JSON.parse(await saved(page).textContent()))).toEqual(['intro', 'tail quick'])
    await expect(saved(page)).toContainText(STORED)
    await expect(saved(page)).not.toContainText('preview-file')

    // and typing goes on at the caret
    await caretToEnd(page)
    await page.keyboard.type('!')
    expect((await state(page)).paragraph).toBe('tail quick!')
  })

  test('keeps what is typed when the text has a slash and non-ASCII characters', async ({ page }) => {
    await open(page)

    await content(page).click()
    await page.keyboard.type('a/b ')
    await page.keyboard.insertText('中文')

    await holdNextUpdate(page)
    const paragraph = await content(page).locator('p').first().elementHandle()

    await page.locator('[data-save]').click()
    await caretToEnd(page)
    await page.keyboard.type(' more', { delay: 80 })

    await expect(page.locator('[data-saves]')).toHaveText('1', { timeout: 15000 })
    const after = await state(page)
    expect(after.paragraph).toBe('a/b 中文 more')
    expect(after.before).toBe('a/b 中文 more')
    expect(await paragraph.evaluate((el) => el.isConnected)).toBe(true)

    await page.locator('[data-save]').click()
    await expect(page.locator('[data-saves]')).toHaveText('2')
    await expect.poll(async () => textsOf(JSON.parse(await saved(page).textContent()))).toEqual(['a/b 中文 more'])
  })

  test('a text-only save does not redraw the document when the stored value comes back', async ({ page }) => {
    await open(page)

    await content(page).click()
    await page.keyboard.type('a/b ')
    await page.keyboard.insertText('中文')
    const paragraph = await content(page).locator('p').first().elementHandle()

    // setContent() is a change of the document: count them from here
    await editorOf(page).evaluate((el) => {
      window.docChanges = 0
      el._x_dataStack[0].editor().on('transaction', ({ transaction }) => { if (transaction.docChanged) window.docChanges++ })
    })

    // no hold: the stored string is PHP's encoding of the same document
    await page.locator('[data-save]').click()
    await expect(page.locator('[data-saves]')).toHaveText('1')
    await page.waitForTimeout(300)

    expect(await page.evaluate(() => window.docChanges)).toBe(0)
    expect(await paragraph.evaluate((el) => el.isConnected)).toBe(true)
    await caretToEnd(page)
    await page.keyboard.type('!')
    expect((await state(page)).paragraph).toBe('a/b 中文!')
  })
})

test('a change the server makes still replaces the document', async ({ page }) => {
  await open(page)

  await content(page).click()
  await page.keyboard.type('typed by the user')
  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('1')
  await page.keyboard.type(' and more')

  await page.locator('[data-replace]').click()
  await expect(content(page)).toContainText('Loaded by the server')
  await expect(content(page)).not.toContainText('typed by the user')

  // and the editor goes on from there: the old text is not an echo any more
  await caretToEnd(page)
  await page.keyboard.type('!')
  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('2')
  await expect(saved(page)).toContainText('Loaded by the server!')
})

test('a revert to what an earlier save stored replaces the document', async ({ page }) => {
  await open(page)

  await content(page).click()
  await page.keyboard.type('first')
  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('1')

  // edited since, with no request in flight: the revert is the server's own change, though the editor sent that document once
  await caretToEnd(page)
  await page.keyboard.type(' edited')
  expect((await state(page)).paragraph).toBe('first edited')

  await page.locator('[data-revert]').click()
  await expect.poll(async () => (await state(page)).paragraph).toBe('first')

  // and the next save stores it, not the edit
  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('2')
  await expect.poll(async () => textsOf(JSON.parse(await saved(page).textContent()))).toEqual(['first'])
})

test('a document the page was loaded with, not typed, is the one an answer is matched to', async ({ page }) => {
  await open(page)

  // the stored row has its slashes escaped; the editor has never emitted anything
  const stored = '{"type":"doc","content":[{"type":"paragraph","attrs":{"textAlign":null},"content":[{"type":"text","text":"a\\/b"}]}]}'
  await editorOf(page).evaluate((el, value) => { el._x_dataStack[0].editorContent = value }, stored)
  await expect.poll(async () => textsOf((await state(page)).doc)).toEqual(['a/b'])

  await holdNextUpdate(page)
  await page.locator('[data-save]').click()
  await caretToEnd(page)
  await page.keyboard.type(' typed', { delay: 80 })

  await expect(page.locator('[data-saves]')).toHaveText('1', { timeout: 15000 })
  expect((await state(page)).paragraph).toBe('a/b typed')

  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('2')
  await expect.poll(async () => textsOf(JSON.parse(await saved(page).textContent()))).toEqual(['a/b typed'])
})

test('two editors on one component: typing in one during a save leaves the other alone, and both are saved', async ({ page }) => {
  await open(page)

  await content(page, 0).click()
  await page.keyboard.type('alpha')
  await content(page, 1).click()
  await page.keyboard.type('beta')
  const other = await content(page, 1).locator('p').first().elementHandle()

  await holdNextUpdate(page)
  await page.locator('[data-save]').click()
  await caretToEnd(page, 0)
  await page.keyboard.type(' more', { delay: 80 })

  await expect(page.locator('[data-saves]')).toHaveText('1', { timeout: 15000 })
  expect((await state(page, 0)).paragraph).toBe('alpha more')
  expect((await state(page, 1)).paragraph).toBe('beta')
  expect(await other.evaluate((el) => el.isConnected)).toBe(true)

  // and the other way round, during the second save
  await holdNextUpdate(page)
  await page.locator('[data-save]').click()
  await caretToEnd(page, 1)
  await page.keyboard.type(' too', { delay: 80 })

  await expect(page.locator('[data-saves]')).toHaveText('2', { timeout: 15000 })
  expect((await state(page, 0)).paragraph).toBe('alpha more')
  expect((await state(page, 1)).paragraph).toBe('beta too')

  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('3')
  await expect.poll(async () => textsOf(JSON.parse(await saved(page).textContent()))).toEqual(['alpha more'])
  await expect.poll(async () => textsOf(JSON.parse(await savedExtra(page).textContent()))).toEqual(['beta too'])
})

test('a save that fails while the user types keeps the text, and the next save works', async ({ page }) => {
  await open(page)

  await content(page).click()
  await page.keyboard.type('before')

  await holdNextUpdate(page, { fail: true })
  await page.locator('[data-save]').click()
  await caretToEnd(page)
  await page.keyboard.type(' typed', { delay: 80 })

  // Livewire shows its error for a 500: let it, then close it
  await expect(page.locator('#livewire-error')).toBeVisible({ timeout: 15000 })
  await page.keyboard.press('Escape')
  await expect(page.locator('#livewire-error')).toHaveCount(0)

  expect((await state(page)).paragraph).toBe('before typed')
  await expect(page.locator('[data-saves]')).toHaveText('0')

  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('1')
  await expect.poll(async () => textsOf(JSON.parse(await saved(page).textContent()))).toEqual(['before typed'])
  expect((await state(page)).paragraph).toBe('before typed')
})

test('a save that left with an empty editor keeps what is typed while it is in flight', async ({ page }) => {
  await open(page)

  // typed and deleted again: the value that leaves is empty, which the host stores as null and writes back as null
  await content(page).click()
  await page.keyboard.type('x')
  await page.keyboard.press('Backspace')
  expect((await state(page)).paragraph).toBe('')

  await holdNextUpdate(page)
  await page.locator('[data-save]').click()
  await caretToEnd(page)
  await page.keyboard.type('typed after', { delay: 80 })

  await expect(page.locator('[data-saves]')).toHaveText('1', { timeout: 15000 })
  expect((await state(page)).paragraph).toBe('typed after')

  await page.locator('[data-save]').click()
  await expect(page.locator('[data-saves]')).toHaveText('2')
  await expect.poll(async () => textsOf(JSON.parse(await saved(page).textContent()))).toEqual(['typed after'])
})

test('a form the host empties after a save empties the editor', async ({ page }) => {
  await open(page)

  await content(page).click()
  await page.keyboard.type('abc')

  await page.locator('[data-save-clear]').click()
  await expect(page.locator('[data-saves]')).toHaveText('1')
  await expect.poll(async () => (await state(page)).paragraph).toBe('')
  expect(await editorOf(page).evaluate((el) => el._x_dataStack[0].editor().isEmpty)).toBe(true)

  // and it takes new text from there
  await caretToEnd(page)
  await page.keyboard.type('next')
  expect((await state(page)).paragraph).toBe('next')
})

test('a change the server makes shows in a locked editor too', async ({ page }) => {
  await open(page)

  // the same response locks the editor (readonly, which a morph carries across) and changes its document
  await page.locator('[data-replace-locked]').click()
  await expect(editorOf(page)).toHaveAttribute('readonly', '')
  await expect(content(page)).toContainText('Loaded by the server')
  expect(await editorOf(page).evaluate((el) => el._x_dataStack[0].isLocked())).toBe(true)
})

test('a save whose answer locks the editor shows what the server sent, not what was typed meanwhile', async ({ page }) => {
  await open(page)

  await content(page).click()
  // non-ASCII, so the stored string differs from the one the editor sent (PHP escapes it) and the answer reaches the editor as a value
  await page.keyboard.type('before the save ')
  await page.keyboard.insertText('中文')
  await holdNextUpdate(page)
  await page.locator('[data-save-lock]').click()
  await expect(page.locator('[data-saves]')).toHaveText('0')
  await caretToEnd(page)
  await page.keyboard.type(' and typed while it was in flight')
  expect((await state(page)).paragraph).toBe('before the save 中文 and typed while it was in flight')

  // the answer locks the editor: nothing could write the kept text back to the model, so the editor and the model must agree
  await expect(page.locator('[data-saves]')).toHaveText('1', { timeout: HOLD + 10000 })
  await expect(editorOf(page)).toHaveAttribute('readonly', '')
  await expect(content(page)).toContainText('before the save')
  await expect(content(page)).not.toContainText('typed while it was in flight')
  expect((await state(page)).paragraph).toBe('before the save 中文')
  await expect(saved(page)).toContainText('before the save')
  // and the value the next request would send is the same document
  expect(await editorOf(page).evaluate((el) => el._x_dataStack[0].editorContent)).not.toContain('typed while it was in flight')
})
