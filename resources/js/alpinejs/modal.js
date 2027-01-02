import dialog from '../helpers/dialog'

// What Enter would run: a button, a link, or a table row with an href. A custom select's trigger is a form field, Enter on it only
// opens its list: it has role="combobox", or only aria-haspopup="listbox" when it is searchable.
const ACTION = ':is(a, area, button, input[type=button], input[type=submit], input[type=reset], input[type=image], [role=button], [role=link], [data-atom-table-row][data-href]):not([role=combobox], [aria-haspopup=listbox])'

export default (config) => {
    return {
        name: config.name,
        escapable: config.escapable,

        showModal (e) {
            if (this.name === e.detail.name) {
                if (this.$root.open) return // showModal() throws on an already-open dialog

                let variant = e.detail.variant
                let position = e.detail.position

                if (variant === 'slide') {
                    if (position === 'left') this.$root.setAttribute('data-atom-modal-slide-left', true)
                    else if (position === 'bottom') this.$root.setAttribute('data-atom-modal-slide-bottom', true)
                    else this.$root.setAttribute('data-atom-modal-slide', true)
                }
                else this.$root.setAttribute('data-atom-modal', true)

                this.$root.showModal();
                this.keepActionUnfocused()
                this.$root.setAttribute('data-open', '')
                this.$dispatch('opened')
            }
        },

        // showModal() focuses the first control. When that is a button or a link, the Enter that opened the modal, pressed again,
        // would run it: the dialog itself takes the focus instead, and is still announced as one. A form field and an element with
        // `autofocus` keep it. Atom's alert and confirm (data-atom-first-focus) keep theirs: Enter on OK or Cancel is expected.
        keepActionUnfocused () {
            const first = document.activeElement

            if (this.$root.hasAttribute('data-atom-first-focus')) return
            if (!this.$root.contains(first) || first.hasAttribute('autofocus') || !first.matches(ACTION)) return

            // not every engine focuses a <dialog> that has no tabindex
            this.$root.setAttribute('tabindex', '-1')
            this.$root.focus()
        },

        closeModal (e = null) {
            // Livewire's $dispatch('atom-modal-close') with no payload delivers a
            // CustomEvent whose detail is NULL, not {} — and that no-payload form is
            // the documented way to close the enclosing modal from inside it. Reading
            // e.detail.name directly threw on every modal listening on the page, so a
            // single close fired one TypeError per open modal component.
            const name = e?.detail?.name

            if (
                !e
                || this.name === name
                || (!name && this.$root.contains(e.target))
            ) {
                this.$root.close();
                this.resetModal()
            }
        },

        resetModal () {
            this.$root.removeAttribute('data-open');
            this.$root.removeAttribute('data-atom-modal-slide-left');
            this.$root.removeAttribute('data-atom-modal-slide-bottom');
            this.$root.removeAttribute('data-atom-modal-slide');
            this.$root.removeAttribute('data-atom-modal');
            this.$dispatch('closed', config.name)
        },

        // A non-escapable modal also refuses the cancel where closedby="none" does not exist (Safari). Chromium and Firefox let
        // a page prevent only two cancels in a row, which is why this is not the only guard.
        cancelModal (e) {
            if (!this.escapable) e.preventDefault()
        },

        ...dialog({
            shown: (c) => c.$root.hasAttribute('data-open'),
            close: (c, e) => c.closeModal(e),
            reset: (c) => c.resetModal(),
            escapable: (c) => c.escapable,
            requireOpen: true,
            insideRect: true,
        }),
    }
}
