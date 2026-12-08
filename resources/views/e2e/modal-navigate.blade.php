<atom:html title="E2E: Modal Navigate" :vite="[]" :dark="false" class="min-h-screen bg-white">
{{-- Hosts the Livewire fixture (tests/Fixtures/ModalNavigateFixture.php): a dialog open during a wire:navigate page swap
     (issue #314). `plain` has no component, so nothing on it owns a `task` in the URL. The persisted modal and menu outlive the swap. --}}
{{-- Controls behind every dialog, outside the component and `@persist`: the spec clicks and types into them after a swap --}}
<div class="p-4">
    <button type="button" data-behind x-data="{ clicks: 0 }" x-on:click="clicks++" x-bind:data-clicks="clicks">Behind</button>
    <input type="text" data-behind-field>
    <input type="text" data-behind-next>
    <button type="button" data-open="nav-after" x-data x-on:click="atom.modal('nav-after').show()">Open after</button>

    <atom:modal name="nav-after">
        <input type="text" data-after-field>
    </atom:modal>
</div>

@if (request()->segment(4) === 'plain')
    <div class="p-4" data-page="plain">
        <a href="/atom/e2e/modal-navigate/task?task=7" wire:navigate data-go-task>Task page</a>
        <div style="height: 3000px"></div>
    </div>
@else
    <livewire:atom-e2e-modal-navigate />
@endif

@persist('modal-navigate')
    <div class="p-4">
        <button type="button" data-open="nav-persisted" x-data x-on:click="atom.modal('nav-persisted').show()">Open persisted</button>

        <atom:modal name="nav-persisted">
            <a href="/atom/e2e/modal-navigate/next" wire:navigate data-go>Next page</a>
            <a href="/atom/e2e/modal-navigate" wire:navigate data-go-start>Start page</a>
        </atom:modal>

        <button type="button" data-open="nav-persisted-command" x-data x-on:click="atom.command('nav-persisted-command').show()">Open persisted palette</button>

        <atom:command name="nav-persisted-command" :shortcut="false">
            <atom:command.item>Persisted item</atom:command.item>
        </atom:command>

        {{-- a gated action whose menu outlives the swap, for the confirm gate's focus return (resources/js/helpers/confirm-gate.js) --}}
        <atom:dropdown>
            <atom:button data-testid="more">More</atom:button>

            <atom:menu popover>
                <atom:menu.item confirm="Archive it?" x-on:click="window.__acted = (window.__acted || 0) + 1" data-testid="gated">Archive</atom:menu.item>
            </atom:menu>
        </atom:dropdown>
    </div>
@endpersist

<atom:confirm />

{{-- `held` and `landing` keep the fields modal, and the toast, across the swap --}}
@if (in_array(request()->segment(4), ['held', 'landing'], true))
    @persist('modal-navigate-held')
        <div class="p-4">
            <button type="button" data-open="nav-held" x-data x-on:click="atom.modal('nav-held').show()">Open held</button>

            <atom:modal name="nav-held">
                <livewire:atom-e2e-modal-navigate-fields />
            </atom:modal>

            <atom:toast />
        </div>
    @endpersist
@else
    <atom:toast />
@endif

@livewireScripts
</atom:html>
