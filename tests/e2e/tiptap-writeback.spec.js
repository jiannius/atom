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
const editorOf = (page) => page.locator('[x-data*="tiptap("]').first()
const content = (page) => page.locator('.editor-content').first()

const open = async (page) => {
  await page.goto('/atom/e2e/editor-writeback')
  await expect(content(page)).toBeVisible({ timeout: 15000 })
}

// run in the page: the editor's document, and where the caret is (the paragraph's text before it)
const state = (page) => editorOf(page).evaluate((el) => {
  const ed = el._x_dataStack[0].editor()
  const { $from } = ed.state.selection
  return {
    doc: ed.getJSON(),
    before: $from.parent.textContent.slice(0, $from.parentOffset),
    paragraph: $from.parent.textContent,
  }
})

// focus() takes the focus on the next frame, so wait for it before typing
const caretToEnd = async (page) => {
  await editorOf(page).evaluate((el) => el._x_dataStack[0].editor().commands.focus('end'))
  await expect.poll(() => editorOf(page).evaluate((el) => el._x_dataStack[0].editor().isFocused)).toBe(true)
}

// hold the next Livewire update response for HOLD ms (the request itself reaches the server at once)
const holdNextUpdate = async (page) => {
  let held = false
  await page.route(/\/livewire[^/]*\/update/, async (route) => {
    if (held) return route.continue()
    held = true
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
