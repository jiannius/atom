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

    {{-- a non-escapable modal on top of an escapable one: Escape closes neither --}}
    <button type="button" data-open="outer2" x-data x-on:click="atom.modal('esc-second').show()">Open outer 2</button>

    <atom:modal name="esc-second" x-on:closed.self="window.__outer2Closed = (window.__outer2Closed || 0) + 1">
        <h2>Outer 2</h2>
        <button type="button" data-open-pinned x-data x-on:click="atom.modal('esc-pinned').show()">Open pinned</button>

        <atom:modal name="esc-pinned" :escapable="false" x-on:closed.self="window.__pinnedClosed = (window.__pinnedClosed || 0) + 1">
            <h2>Pinned</h2>
        </atom:modal>
    </atom:modal>
</div>
