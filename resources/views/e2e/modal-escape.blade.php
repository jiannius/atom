<atom:html title="E2E: Modal Escape" :vite="[]" :dark="false" class="min-h-screen bg-white">
{{-- Hosts the Livewire fixture (tests/Fixtures/ModalEscapeFixture.php) so the E2E can close a modal with Escape
     while focus is on the body, as it is after a re-render removes the focused button (issue #305). --}}
<livewire:atom-e2e-modal-escape />

@livewireScripts
</atom:html>
