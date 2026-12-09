<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Jiannius\Atom\Traits\WithTable;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * A table whose columns declare `raw:` sorts: the component a signed sort is rendered for.
 */
class RawSortFixture extends Component
{
    use WithPagination;
    use WithTable;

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
