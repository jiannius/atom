<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Jiannius\Atom\Traits\AtomComponent;
use Livewire\Component;

/**
 * Hosts modals the e2e closes with Escape while focus is on the body (issue #305): the button that
 * had focus is removed by a re-render, so the keydown never reaches the dialog and only the
 * browser's own cancel/close runs. `wire:closed` counts the server-side dismissals.
 */
class ModalEscapeFixture extends Component
{
    use AtomComponent;

    public bool $running = false;

    public int $dismissed = 0;

    /**
     * Swap the button that has focus for a plain line of text, so focus falls to the body.
     */
    public function start(): void
    {
        $this->running = true;
    }

    /**
     * Runs from `wire:closed` on the modal.
     */
    public function dismiss(): void
    {
        $this->running = false;
        $this->dismissed++;
    }

    /**
     * Render the fixture view.
     */
    public function render()
    {
        return view('atom-test::modal-escape');
    }
}
