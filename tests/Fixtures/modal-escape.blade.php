<div class="p-4">
    <div>Dismissed: <span data-dismissed>{{ $dismissed }}</span></div>

    <button type="button" data-open="basic" x-data x-on:click="atom.modal('esc-basic').show()">Open basic</button>
    <button type="button" data-open="locked" x-data x-on:click="atom.modal('esc-locked').show()">Open locked</button>
    <button type="button" data-open="outer" x-data x-on:click="atom.modal('esc-outer').show()">Open outer</button>

    {{-- x-on:closed counts the event on the page, wire:closed runs a server method --}}
    <atom:modal name="esc-basic" wire:closed="dismiss" x-on:closed="window.__closed = (window.__closed || 0) + 1">
        <h2>Basic</h2>

        @if (! $running)
            <button type="button" data-start wire:click="start">Start</button>
        @else
            <p data-running>Running</p>
        @endif
    </atom:modal>

    <atom:modal name="esc-locked" :escapable="false" x-on:closed="window.__lockedClosed = (window.__lockedClosed || 0) + 1">
        <h2>Locked</h2>
        <p>Escape does not close this one.</p>
    </atom:modal>

    {{-- a modal that opens another: Escape closes only the top one --}}
    <atom:modal name="esc-outer" x-on:closed.self="window.__outerClosed = (window.__outerClosed || 0) + 1">
        <h2>Outer</h2>
        <button type="button" data-open-inner x-data x-on:click="atom.modal('esc-inner').show()">Open inner</button>

        <atom:modal name="esc-inner" x-on:closed.self="window.__innerClosed = (window.__innerClosed || 0) + 1">
            <h2>Inner</h2>
        </atom:modal>
    </atom:modal>
</div>
