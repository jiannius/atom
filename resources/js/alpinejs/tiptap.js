import onMorphed, { stopMorphed } from '../helpers/morphed'

// Said once per page, by the first editor that finds Livewire.hook missing.
let warnedAboutHook = false

export default (config) => {
    let tiptap
    let root

    // The editor is behind `wire:ignore`, so what says whether it can be edited is two attributes on its root: `data-atom-disabled` (self or inherited; see
    // Attributes::disabledBy) and a host `readonly`. A morph carries both across (helpers/morphed.js). They are read from the DOM at event time, here, so a
    // handler never trusts a flag that a morph may not have reached yet; `off` and `ro` below mirror them only for what Alpine binds (the toolbar, the buttons).
    const isLocked = () => !root || root.hasAttribute('data-atom-disabled') || root.hasAttribute('readonly')

    // what a command does while the editor is locked: nothing. The editor's own commands still change a non-editable document (a bubble menu, a toolbar
    // menu left open), so every toolbar and menu command goes through commands() and is refused here, not hidden by CSS alone
    const inert = new Proxy({}, { get: () => () => false })

    // ProseMirror creates the contenteditable, so the textbox role and its state are given through the editor's config, and again when a morph changes the state
    const attributes = () => {
        const disabled = root?.getAttribute('data-atom-disabled')

        return {
            class: config.class,
            role: 'textbox',
            'aria-multiline': 'true',
            // a disabled editor says so, a read-only one (a disabled form's, or the host's own) says that; the editor really is a non-editable textbox
            ...(disabled === 'self' ? { 'aria-disabled': 'true' } : (isLocked() ? { 'aria-readonly': 'true' } : {})),
            ...(config.labelledby ? { 'aria-labelledby': config.labelledby } : {}),
        }
    }
    let applied = null

    // The documents that left in a Livewire request of this component that has no answer yet.
    let inFlight = []

    const parseContent = (value) => {
        if (!value) return ''
        if (typeof value !== 'string') return value
        const trimmed = value.trim()
        if (trimmed.startsWith('{') || trimmed.startsWith('[')) {
            try { return JSON.parse(trimmed) } catch (e) { return value }
        }
        return value
    }

    // Key-sorted, `{}` and `[]` alike (PHP reads an empty object back as an empty array),
    // with every image's src left out when `ignoreSrc` is set.
    const canonical = (node, ignoreSrc) => {
        if (Array.isArray(node)) return node.map(item => canonical(item, ignoreSrc))
        if (!node || typeof node !== 'object') return node
        const out = {}
        Object.keys(node).sort().forEach(key => {
            if (node[key] === undefined) return
            if (ignoreSrc && node.type === 'image' && key === 'attrs' && node.attrs && typeof node.attrs === 'object') {
                const { src, ...attrs } = node.attrs
                out.attrs = canonical(attrs, ignoreSrc)
            }
            else out[key] = canonical(node[key], ignoreSrc)
        })
        return Object.keys(out).length ? out : []
    }

    const fingerprint = (doc, ignoreSrc = false) => JSON.stringify(canonical(doc, ignoreSrc))

    // Every image src of a document, in document order.
    const imageSources = (node, found = []) => {
        if (!node || typeof node !== 'object') return found
        if (node.type === 'image') found.push(node.attrs?.src)
        if (Array.isArray(node.content)) node.content.forEach(child => imageSources(child, found))
        return found
    }

    return {
        ts: 0,
        off: null,
        ro: false,
        synced: null,
        loading: true,
        editorContent: config.content ?? '',
        files: [],

        // for the bindings (the toolbar of the editor, the buttons of the composer); not reactive to the DOM, so a handler asks isLocked()
        get locked () { return !!this.off || this.ro },
        isLocked,

        init () {
            root = this.$root
            this.readState()

            onMorphed(() => {
                this.readState()
                this.applyState()
            }, { owner: this.$root, key: '_atomTiptapStopMorph', scope: root })

            import('../tiptap.js').then(() => this.createTiptap())
            this.watchRequests()

            this.$watch('editorContent', value => {
                if (!tiptap) return
                if (value === this.synced) return
                this.receive(value)
            })
        },

        /**
         * Note the document the editor's value holds each time its component sends a request, until the
         * answer is handled: that is the only document the answer can be an echo of. It is `editorContent`,
         * not the editor's last emission, because that is the value Livewire reads for the request (a value
         * the page was loaded with, or a server change, was never emitted by the editor). A value the server
         * sets that is not the one that left (a revert to an earlier document, another record) is its own change.
         */
        watchRequests () {
            let id

            try { id = this.$wire?.$id } catch (e) { return }
            if (!id || config.chat) return

            if (typeof window.Livewire?.hook !== 'function') {
                if (!warnedAboutHook) console.warn('atom: Livewire.hook is not available, so the editor cannot tell the answer to a save from a change the server made, and typing while a save is in flight may be replaced by it.')
                warnedAboutHook = true
                return
            }

            this.stopWatchingRequests = window.Livewire.hook('commit', ({ component, respond, fail }) => {
                if (component.id !== id) return

                // an empty value is recorded too: the host turns it into null, and that must not wipe what is typed meanwhile
                const sent = { doc: this.editorContent || '' }
                // a macrotask later: the answer's value reaches the watcher in a microtask, before that. Livewire
                // 4.0 calls respond before it merges the answer (in the same task), 4.4 after it has morphed.
                const done = () => setTimeout(() => { inFlight = inFlight.filter(item => item !== sent) })

                inFlight.push(sent)
                respond(done)
                fail(done)
            })
        },

        /**
         * A value arrived from the server. The editor keeps what it has (and the cursor in it) unless the
         * server changed the document: a save that is still in flight returns the document as it was when
         * the request left, which is older than what has been typed since, and the host may write back the
         * stored image URLs over the temporary ones (or a text with its slashes escaped by PHP). So:
         * the same document is ignored; the answer to a request that carried a document equal to it (image
         * srcs apart) has only its image srcs taken over; anything else is the server's own change and
         * replaces the document.
         */
        receive (value) {
            const incoming = parseContent(value)

            if (incoming && typeof incoming === 'object') {
                if (fingerprint(incoming) === fingerprint(tiptap.getJSON())) return

                // a locked editor takes the server's document as it is: the host locked it in the answer, so no more edits,
                // and sync() would not write a kept one back to the model (the editor would show text the model never gets)
                const echoed = isLocked() ? null : this.echoOf(incoming)

                if (echoed) {
                    const swapped = this.takeOverImageSources(echoed, incoming)

                    // the server's value overwrote the editor's (newer) one in the model: put the editor's back,
                    // or the next save would send the document as it was when the last one left. Not needed when
                    // the editor holds what came back (images apart), unless the stored image URLs went onto it.
                    if (swapped || fingerprint(incoming, true) !== fingerprint(tiptap.getJSON(), true)) this.sync()
                    return
                }
            }
            else if (!incoming) {
                if (tiptap.isEmpty) return

                // an empty value for a request that left empty is its answer, and what is typed since stays
                if (!isLocked() && inFlight.some(item => !item.doc)) return this.sync()
            }

            this.synced = null
            // a push shows even when the editor is locked, and is never sent back (emitUpdate: false), so it does not go through commands()
            tiptap.commands.setContent(incoming, { emitUpdate: false })
        },

        // The document of a request still waiting for its answer that the incoming one is, whatever its image srcs say.
        echoOf (incoming) {
            const wanted = fingerprint(incoming, true)

            for (let i = inFlight.length - 1; i >= 0; i--) {
                const doc = parseContent(inFlight[i].doc)
                if (doc && typeof doc === 'object' && fingerprint(doc, true) === wanted) return doc
            }
        },

        // Put the incoming srcs on the images the editor holds now, where they have the ones it sent,
        // without touching the text, the cursor or the undo history.
        takeOverImageSources (sent, incoming) {
            const was = imageSources(sent)
            const now = imageSources(incoming)
            const swap = new Map()

            was.forEach((src, i) => {
                if (src && now[i] && src !== now[i] && !swap.has(src)) swap.set(src, now[i])
            })

            const tr = tiptap.state.tr

            tiptap.state.doc.descendants((node, pos) => {
                if (node.type.name === 'image' && swap.has(node.attrs.src)) {
                    tr.setNodeMarkup(pos, undefined, { ...node.attrs, src: swap.get(node.attrs.src) })
                }
            })

            if (!tr.docChanged) return false

            tiptap.view.dispatch(tr.setMeta('addToHistory', false).setMeta('preventUpdate', true))
            return true
        },

        createTiptap () {
            const _this = this
            this.readState()
            applied = `${isLocked()}|${JSON.stringify(attributes())}`

            tiptap = Tiptap({
                element: this.$refs.editor,
                disableEnterKey: config.chat,
                config: {
                    content: parseContent(this.editorContent),
                    placeholder: config.placeholder,
                    editable: !isLocked(),
                    autofocus: isLocked() ? false : config.autofocus,
                    editorProps: {
                        // the contenteditable is not a form control, so it is named here
                        // rather than by a <label for> — see components/tiptap/index.blade.php
                        attributes: attributes(),
                        ...(config.chat ? { handlePaste: () => true, handleDrop: () => true } : {}),
                    },
                    onCreate ({ editor }) {
                        _this.loading = false
                        _this.ts++
                        if (config.chat) {
                            editor.options.element.addEventListener('editor-enter', () => _this.sync())
                        }
                    },
                    onSelectionUpdate () { _this.ts++ },
                    onTransaction () { _this.ts++ },
                    ...(config.chat
                        ? {}
                        : (config.lazy ? { onBlur: () => _this.sync() } : { onUpdate: () => _this.sync() })),
                },
                bubbleMenus: {
                    linkMenu: this.$root.querySelector('.tiptap-menu .link-menu'),
                    imageMenu: this.$root.querySelector('.tiptap-menu .image-menu'),
                    tableMenu: this.$root.querySelector('.tiptap-menu .table-menu'),
                    youtubeMenu: this.$root.querySelector('.tiptap-menu .youtube-menu'),
                },
                mentionTemplate: this.$root.querySelector('.tiptap-mention'),
            })
        },

        readState () {
            this.off = root.getAttribute('data-atom-disabled')
            this.ro = root.hasAttribute('readonly')
        },

        // follow a morph: the surface is editable again, or not. No `update` is emitted (setOptions, not setEditable's default), because a flip is not an edit
        // and the value pushed to the model would be a re-serialised copy of the one the page already holds
        applyState () {
            if (!tiptap) return

            const key = `${isLocked()}|${JSON.stringify(attributes())}`
            if (key === applied) return
            applied = key

            tiptap.setOptions({ editable: !isLocked(), editorProps: { ...tiptap.options.editorProps, attributes: attributes() } })
            // the bubble menus close with it (their shouldShow reads isEditable)
            if (isLocked() && tiptap.isFocused) tiptap.commands.blur()
            this.ts++
        },

        destroy () {
            stopMorphed(this.$root, '_atomTiptapStopMorph')
            this.stopWatchingRequests?.()
        },

        editor () { return tiptap },
        can () { return tiptap.can() },
        commands () {
            if (isLocked()) return inert
            tiptap.chain().focus()
            return tiptap.commands
        },
        isActive (...args) { return this.ts >= 0 && tiptap?.isActive(...args) },
        isEmpty () { return !tiptap || tiptap.isEmpty },

        paste (e) {
            if (!config.chat) return
            if (isLocked()) { e.preventDefault(); return }
            const clipboard = e.clipboardData
            const files = Array.from(clipboard.items).filter(i => i.kind === 'file').map(i => i.getAsFile())
            const text = clipboard.getData('text')
            if (files.length) this.readFiles(files)
            else if (text) this.commands().insertContent(text)
        },

        drop (e) {
            if (!config.chat || isLocked()) return
            this.readFiles(e.dataTransfer.files)
        },

        readFiles (files) {
            if (isLocked() || !files || !files.length) return
            this.files = [
                ...this.files,
                ...Array.from(files).map(file => ({
                    file,
                    src: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
                })),
            ]
            this.$nextTick(() => this.commands().focus())
        },

        sync () {
            if (isLocked() || !tiptap.isEditable) return

            if (config.chat) {
                const body = tiptap.isEmpty ? '' : tiptap.getHTML()
                this.$dispatch('input', { body, files: this.files.map(f => f.file) })
                this.$nextTick(() => { tiptap.commands.clearContent(); this.files = [] })
                return
            }

            this.editorContent = this.synced = tiptap.isEmpty ? '' : JSON.stringify(tiptap.getJSON())
            this.$dispatch('input', this.editorContent)
        },
    }
}
