<atom:html title="E2E: Editor Writeback" :vite="[]" :dark="false" class="min-h-screen bg-white">
{{-- Hosts the Livewire fixture (tests/Fixtures/EditorWritebackFixture.php): an editor whose save writes the
     cast-converted document back to the property, so the e2e can type while a save is still in flight. --}}
<div class="p-4">
    <livewire:atom-e2e-editor-writeback />
</div>

@livewireScripts
</atom:html>
