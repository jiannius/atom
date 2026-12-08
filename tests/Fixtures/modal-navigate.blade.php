<div class="p-4" data-page="{{ $page }}">
    <h1>{{ $page }}</h1>

    <div>Task: <span data-task>{{ $task }}</span></div>
    <div>Closes: <span data-closes>{{ $closes }}</span></div>

    @if ($page === 'start')
        <a href="/atom/e2e/modal-navigate/next" wire:navigate data-go-next>Next page</a>
        <button type="button" data-open="nav-plain" x-data x-on:click="atom.modal('nav-plain').show()">Open</button>
        <button type="button" data-open="nav-slide" x-data x-on:click="atom.modal('nav-slide').slide()">Open slide</button>
        <button type="button" data-open="nav-left" x-data x-on:click="atom.modal('nav-left').slide('left')">Open left</button>
        <button type="button" data-open="nav-bottom" x-data x-on:click="atom.modal('nav-bottom').slide('bottom')">Open bottom</button>

        @foreach (['nav-plain', 'nav-slide', 'nav-left', 'nav-bottom'] as $modal)
            <atom:modal :name="$modal" wire:key="{{ $modal }}">
                <a href="/atom/e2e/modal-navigate/next" wire:navigate data-go>Go</a>
            </atom:modal>
        @endforeach

        <atom:modal name="nav-idle">Never opened</atom:modal>
    @elseif ($page === 'next')
        <a href="/atom/e2e/modal-navigate" wire:navigate data-go-start>Start page</a>
        <button type="button" data-open="nav-next" x-data x-on:click="atom.modal('nav-next').show()">Open</button>

        <atom:modal name="nav-next">On the next page</atom:modal>
    @elseif (in_array($page, ['wired', 'redirect', 'script'], true))
        @php($method = ['wired' => 'recordClosed', 'redirect' => 'redirectOnClose', 'script' => 'scriptOnClose'][$page])

        <button type="button" data-open="nav-wired" x-data x-on:click="atom.modal('nav-wired').show()">Open</button>

        {{-- `closed` is atom's event, `close` the dialog's own: neither may reach the host when the page is swapped --}}
        <atom:modal name="nav-wired" wire:closed="{{ $method }}" x-on:close="window.__nativeClose = (window.__nativeClose || 0) + 1">
            <a href="/atom/e2e/modal-navigate/next?task=keep" wire:navigate data-go>Go</a>
        </atom:modal>
    @elseif ($page === 'task')
        <button type="button" data-open-task wire:click="openTask('9')">Open task 9</button>

        <atom:modal name="nav-task" x-on:closed.window="$wire.set('task', '')">
            <a href="/atom/e2e/modal-navigate/next?task=keep" wire:navigate data-go>Go</a>
            <a href="/atom/e2e/modal-navigate/next" wire:navigate data-go-bare>Go without a query</a>
            <a href="/atom/e2e/modal-navigate/plain?task=keep" wire:navigate data-go-plain>Go to a page with no task of its own</a>
        </atom:modal>
    @elseif ($page === 'fields')
        <button type="button" data-open="nav-fields" x-data x-on:click="atom.modal('nav-fields').show()">Open</button>

        <atom:modal name="nav-fields">
            <livewire:atom-e2e-modal-navigate-fields />
        </atom:modal>
    @elseif ($page === 'dialogs')
        <button type="button" data-open-command x-data x-on:click="atom.command('nav-command').show()">Open palette</button>

        <atom:command name="nav-command">
            <atom:command.item href="/atom/e2e/modal-navigate/next" wire:navigate>Go to next</atom:command.item>
            <atom:command.item>Alpha</atom:command.item>
            <atom:command.item>Beta</atom:command.item>
        </atom:command>

        <div data-lightbox>
            @foreach (['one', 'two'] as $image)
                <img src="/atom/e2e/editor-writeback/stored.png?{{ $image }}" alt="{{ $image }}" width="40" height="40"
                    data-lightbox-url="/atom/e2e/editor-writeback/stored.png?{{ $image }}" data-lightbox-name="{{ $image }}"
                    x-data x-on:click="$dispatch('lightbox')">
            @endforeach
        </div>

        <atom:lightbox />
    @endif

    {{-- tall enough to scroll, so a page left locked shows --}}
    <div style="height: 3000px"></div>
</div>
