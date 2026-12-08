<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pages linked with wire:navigate, for a dialog that is open when the page is swapped (issue #314). `start` and `next` hold
 * plain modals, `wired`, `redirect`, `script` and `task` a modal whose close does host work, `dialogs` the palette and lightbox,
 * `fields` a modal with fields that talk to the server (`held` and `landing` keep that one in `@persist`, outside this component).
 */
class ModalNavigateFixture extends Component
{
    public string $page = 'start';

    #[Url]
    public string $task = '';

    public int $closes = 0;

    /**
     * Read which page this is from the path.
     */
    public function mount(): void
    {
        $this->page = request()->segment(4) ?? 'start';
    }

    /**
     * A modal driven by the `task` in the URL: pick one, then show it.
     */
    public function openTask(string $id): void
    {
        $this->task = $id;

        app('atom')->modal('nav-task')->show();
    }

    /**
     * Server work on close.
     */
    public function recordClosed(): void
    {
        $this->closes++;
    }

    /**
     * Server work on close that sends the user somewhere else.
     */
    public function redirectOnClose(): void
    {
        $this->redirect('/atom/e2e/modal-navigate/plain?from=closed', navigate: true);
    }

    /**
     * Server work on close that runs a script in the browser.
     */
    public function scriptOnClose(): void
    {
        $this->js('window.__scripted = (window.__scripted || 0) + 1');
    }

    /**
     * Render the fixture view.
     */
    public function render()
    {
        return view('atom-test::modal-navigate');
    }
}
