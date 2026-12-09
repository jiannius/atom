<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Jiannius\Atom\Traits\AtomComponent;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * A table whose columns declare `raw:` sorts: the component a signed sort is rendered for.
 */
class RawSortFixture extends Component
{
    use AtomComponent;

    /**
     * The paginated items for the table.
     */
    #[Computed]
    public function items()
    {
        return Item::query()->toTable();
    }

    /**
     * Render the fixture view.
     */
    public function render()
    {
        return view('atom-test::raw-sort-fixture');
    }
}
