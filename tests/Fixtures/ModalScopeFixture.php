<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Jiannius\Atom\Traits\AtomComponent;
use Livewire\Component;

/**
 * Hosts a modal whose buttons call Livewire methods named like the modal's own Alpine internals (issue #307).
 * Livewire rewrites a bare `wire:click="name"` to `$wire.name` only when `name` is not a key of an enclosing Alpine
 * scope, so an internal key of the modal's x-data with the same name would swallow the click.
 */
class ModalScopeFixture extends Component
{
    use AtomComponent;

    public int $cancelled = 0;

    public int $cleaned = 0;

    public int $synced = 0;

    /**
     * A host method named like the modal's former `cancel` internal.
     */
    public function cancel(): void
    {
        $this->cancelled++;
    }

    /**
     * A host method named like the modal's former `cleanUp` internal.
     */
    public function cleanUp(): void
    {
        $this->cleaned++;
    }

    /**
     * A host method named like the modal's former `closedNatively` internal.
     */
    public function closedNatively(): void
    {
        $this->synced++;
    }

    /**
     * Render the fixture view.
     */
    public function render()
    {
        return view('atom-test::modal-scope');
    }
}
