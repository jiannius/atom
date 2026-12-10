<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Illuminate\Pagination\LengthAwarePaginator;
use Jiannius\Atom\Traits\WithTable;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Drives the E2E for the checked bar's `tone="accent"`: a table with one row ticked, so the bar is showing. The query string picks
 * the shape (`frameless`, `tone`, `sticky`, `pin`: `sticky-checked-bar`, `rows`: a longer table, `host=hidden`: a frameless panel that
 * hides its overflow even when pinned, `buttons`: how many bulk actions the slot holds, `gap`: a host's `gap-6` on the slot, `menu`: a `checked-menu` slot), so one page covers the framed and the frameless bar, tinted and not, with every text
 * role the bar can print (the count, "select all", "show selected", "clear selection") on screen.
 */
class TableCheckedFixture extends Component
{
    use WithPagination;
    use WithTable;

    public bool $frameless = false;

    public ?string $tone = null;

    public bool $sticky = false;

    public int $buttons = 1;

    /** `?pin=1` sets `sticky-checked-bar` */
    public bool $pin = false;

    /** `?rows=60` makes the table longer than the screen */
    public int $rows = 3;

    /** `?host=hidden` draws the frameless panel with `overflow-hidden` even when pinned */
    public bool $hidingHost = false;

    /** `?delete=1` adds a `type="delete"` bulk action, for the count in its confirm */
    public bool $withDelete = false;

    /** `?menu=1` adds a `checked-menu` slot: an Export item and a `variant="delete"` item */
    public bool $menu = false;

    /** `?menuclick=1` gives the `checked-menu` delete item a `wire:click` of its own, which the gate (not the delete handler) confirms */
    public bool $menuClick = false;

    /** How many records `delete()` has been asked to delete: the visible effect of an accepted confirm */
    public int $deleted = 0;

    /** How many times the view has rendered: `bump()` forces one, for the morph spec */
    public int $renders = 0;

    /** `?deleteclick=1` adds the same delete with a `wire:click` of its own, which the gate (not the delete handler) confirms */
    public bool $deleteClick = false;

    /** A class a host puts on `<x-slot:checked>`: `gap-6` (a literal in the view, so the consumer build sees it) */
    public ?string $gap = null;

    /** @var array<int, array{id: int, name: string}> */
    public const ROWS = [
        ['id' => 1, 'name' => 'Apple'],
        ['id' => 2, 'name' => 'Banana'],
        ['id' => 3, 'name' => 'Cherry'],
    ];

    /**
     * Read the shape from the query string and tick the first row.
     */
    public function mount(): void
    {
        $this->frameless = request()->boolean('frameless');
        $this->tone = request()->query('tone') ?: null;
        $this->sticky = request()->boolean('sticky');
        $this->pin = request()->boolean('pin');
        $this->rows = max(3, min(200, request()->integer('rows', 3)));
        $this->hidingHost = request()->query('host') === 'hidden';
        $this->gap = request()->query('gap') === '6' ? request()->query('gap') : null;
        $this->withDelete = request()->boolean('delete');
        $this->menu = request()->boolean('menu');
        $this->deleteClick = request()->boolean('deleteclick');
        $this->menuClick = request()->boolean('menuclick');
        $this->buttons = max(1, min(5, request()->integer('buttons', 1)));
        $this->_table['checkboxes'] = [1];
    }

    /**
     * What the bulk delete button calls once its dialog is accepted.
     */
    public function delete(): void
    {
        $this->deleted += count($this->_table['checkboxes'] ?? []);
        $this->_table['checkboxes'] = [];
    }

    /**
     * Re-render the view with nothing changed: a morph, for the open menu to survive.
     */
    public function bump(): void
    {
        $this->renders++;
    }

    /**
     * The rows on the page: the three named ones, then numbered ones up to `rows`.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function getListProperty(): array
    {
        $extra = array_map(fn (int $id) => ['id' => $id, 'name' => 'Row '.$id], $this->rows > 3 ? range(4, $this->rows) : []);

        return [...self::ROWS, ...$extra];
    }

    /**
     * A paginator that says there are more rows than the page holds, so "select all" is offered.
     */
    public function getPagerProperty(): LengthAwarePaginator
    {
        return new LengthAwarePaginator($this->list, max(12, $this->rows), $this->rows, 1);
    }

    /**
     * Render the fixture view.
     */
    public function render()
    {
        return view('atom-test::table-checked-fixture');
    }
}
