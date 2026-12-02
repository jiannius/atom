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
                this.$root.setAttribute('data-open', '')
                this.$dispatch('opened')
            }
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
                this.resetModal();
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

        escapeClose () {
            // only close when the modal is escapable
            if (this.escapable) this.closeModal()
        },

        // The browser's own Escape fires `cancel` on the dialog when focus is not
        // inside it (keydown.escape never reaches the dialog then, e.g. focus fell
        // to <body> after a re-render removed the focused button). With focus
        // inside, the keydown handler prevents the default, so no cancel fires and
        // the two never both run for one key press. For a modal atom opened (it
        // carries data-open), prevent the native close and go through closeModal()
        // (or stay open when not escapable), so the cleanup and `closed` always run.
        // A dialog opened some other way (a raw showModal()) has no data-open and
        // keeps the browser's own Escape.
        cancelModal (e) {
            if (!this.$root.hasAttribute('data-open')) return

            e.preventDefault()
            this.escapeClose()
        },

        // Safety net: a dialog closed some way that cannot be prevented (a cancel
        // the browser refuses to let us cancel, a form method="dialog") still gets
        // its cleanup and `closed`, once. `close` is queued, so after closeModal()'s
        // own close() it finds data-open already gone, and after a close and a
        // reopen in the same tick it finds the dialog open again; neither is a
        // native close.
        syncClosed () {
            if (this.$root.open || !this.$root.hasAttribute('data-open')) return

            this.resetModal()
        },

        backdropClick (e) {
            if (e.target !== this.$root) return
            if (e.target.tagName !== 'DIALOG') return

            const rect = e.target.getBoundingClientRect()

            const clickedInDialog = (
                rect.top <= e.clientY &&
                e.clientY <= rect.top + rect.height &&
                rect.left <= e.clientX &&
                e.clientX <= rect.left + rect.width
            )

            if (!clickedInDialog) this.closeModal(e)
        },
    }
}