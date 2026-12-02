<div class="p-4">
    <div>Cancel: <span data-cancelled>{{ $cancelled }}</span></div>
    <div>CleanUp: <span data-cleaned>{{ $cleaned }}</span></div>
    <div>ClosedNatively: <span data-synced>{{ $synced }}</span></div>

    <button type="button" data-open x-data x-on:click="atom.modal('scope-modal').show()">Open</button>

    <atom:modal name="scope-modal" x-on:closed="window.__closed = (window.__closed || 0) + 1">
        <h2>Scope</h2>

        <button type="button" data-cancel wire:click="cancel">cancel</button>
        <button type="button" data-clean-up wire:click="cleanUp">cleanUp</button>
        <button type="button" data-closed-natively wire:click="closedNatively">closedNatively</button>
        <button type="button" data-cancel-later wire:click="$refresh; cancel()">$refresh; cancel()</button>
        <button type="button" data-clean-up-later wire:click="$refresh; cleanUp()">$refresh; cleanUp()</button>
        <button type="button" data-closed-natively-later wire:click="$refresh; closedNatively()">$refresh; closedNatively()</button>
    </atom:modal>
</div>
