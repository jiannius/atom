import { tookEscape } from './dialog-escape'

/**
 * The close-side lifecycle a modal and the command palette share, as methods to spread into an Alpine data object:
 * syncClosed (the browser closed the dialog without the component's own close), escapeClose, backdropPress and backdropClick. The method names are what
 * the Blade templates bind, and every hook receives the component as its first argument.
 *
 * - `shown(c)`: the component's own open state (the data-open attribute, a flag), cleared by `reset(c)`.
 * - `close(c, e)`: the component's close; `e` is only the backdrop click, so a keyboard close passes none.
 * - `escapable(c)`: whether Escape may close it (default: always).
 * - `requireOpen`: an Escape that finds the dialog already closed does nothing (the browser moves the focus out of a closed dialog at its
 *   next frame, so a key before that still lands here and would say `closed` again).
 * - `insideRect`: a click on the dialog element only closes it when outside its box (a backdrop click), not on its own padding.
 */
export default ({ shown, close, reset, escapable = () => true, requireOpen = false, insideRect = false }) => ({
    pressedBackdrop: null,

    // The browser closed the dialog without the component's close: an Escape the dialog's own keydown handler never heard (the focus on
    // <body>, a control that stops the key), a <form method="dialog">, a direct close(). `close` is queued, so after the component's own
    // close it finds the state already clean, and after a close and a reopen in one tick it finds the dialog open again.
    syncClosed () {
        // A press recorded before the close must not outlive the open/close cycle.
        this.pressedBackdrop = null

        if (this.$root.open || !shown(this)) return

        reset(this)
    },

    escapeClose (e) {
        // A popover inside took this press (helpers/dialog-escape.js).
        if (tookEscape(e) || (requireOpen && !this.$root.open)) return

        e.preventDefault()

        // The keydown only arrives while the focus is inside the dialog; with the focus on <body>, or in a control that stops the key, the
        // browser's own cancel is what Escape does (see syncClosed). Only close when the dialog is escapable.
        if (escapable(this)) close(this)
    },

    // Whether a point is inside the dialog's box (a backdrop point is not).
    isInsideDialog (e) {
        const rect = this.$root.getBoundingClientRect()

        return (
            rect.top <= e.clientY &&
            e.clientY <= rect.top + rect.height &&
            rect.left <= e.clientX &&
            e.clientX <= rect.left + rect.width
        )
    },

    // Where the press began (x-on:pointerdown). A drag from a field inside the dialog that ends on the backdrop fires its click on the
    // dialog element, their nearest common ancestor, with a point outside the box: without this the end of a text selection reads as a
    // click on the backdrop. `null` is no press seen (a keyboard or script click), which keeps the click-only rule.
    backdropPress (e) {
        this.pressedBackdrop = e.target === this.$root && (!insideRect || !this.isInsideDialog(e))
    },

    backdropClick (e) {
        const pressedBackdrop = this.pressedBackdrop ?? true

        this.pressedBackdrop = null

        // Only a click on the dialog element itself is the backdrop; clicks on inner content have a descendant target.
        if (e.target !== this.$root || !pressedBackdrop) return

        if (insideRect && this.isInsideDialog(e)) return

        close(this, e)
    },
})
