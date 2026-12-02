<atom:html title="E2E: Modal Scope" :vite="[]" :dark="false" class="min-h-screen bg-white">
{{-- Hosts the Livewire fixture (tests/Fixtures/ModalScopeFixture.php): a wire:click inside a modal must reach the
     component's method even when it is named like one of the modal's Alpine internals (issue #307). --}}
<livewire:atom-e2e-modal-scope />

@livewireScripts
</atom:html>
