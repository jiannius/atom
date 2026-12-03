@props([
    'empty' => null,
    'paginate' => null,
    'maxRows' => [50, 100, 200, 400],
    'skeleton' => false,
    'trashed' => false,
    'selectAll' => false,
    'stickySelection' => false,
    'rowsToggleWhenSelected' => false,
])

@php
// First-load skeleton: opt-in, and only while a paginator hasn't loaded yet.
// Gated behind $skeleton so static/synchronous tables are completely unaffected.
$showSkeleton = $skeleton && is_null($paginate);
$skeletonRows = $skeleton === true ? 5 : (int) $skeleton;

// "Select all matching" (cross-page) is opt-in and needs a paginator to know
// the total — the consumer also wires a tableQuery() for $this->tableSelection().
$total = (int) ($paginate?->total() ?? 0);
$canSelectAll = $selectAll && $paginate;

// A filter change swaps the result set out from under the selection. By default
// that clears it, because a bulk action over rows the user can no longer see is
// a surprise. With `sticky-selection` the checked ids are kept instead, so a
// user can build one batch across several searches — the component then owes a
// tableSelectionQuery() (see Traits\AtomComponent) or those ids resolve to
// nothing. select_all always goes: it means "everything matching *this* query",
// which stops being true the moment the query changes.
$onFilterChanged = $stickySelection
    ? 'if ($wire._table?.select_all) $wire.clearTableSelectAll()'
    : 'if ($wire._table?.checkboxes?.length || $wire._table?.select_all) $wire.resetTableCheckboxes()';

// The checked bar normally takes the header's place while a selection exists —
// fine when the selection dies at the next filter change anyway. A sticky table
// has to keep the search and filters reachable instead: holding a selection
// *while you go on searching* is the entire point, and a swapped-out header
// makes the flow impossible. The two bars stack there.
$showHeader = $stickySelection ? 'true' : '!$wire._table.checkboxes.length';

// `rows-toggle-when-selected`: while anything is ticked, a click on a row that has a checkbox cell ticks or unticks that row instead of opening
// it (its `href`, `wire:navigate`, `wire:click` or `x-on:click`), so a stray click cannot throw the selection away. One capture listener on
// the table root, read at click time: the row prints nothing for it, and a table without the prop prints no listener, attribute or hint.
// The row's own checkbox is the one in a cell that is its direct child (a table nested in the row has checkboxes of its own, header included).
// A click on a control inside the row (a link, button, field, label, an element with an interactive role, a `tabindex`, `data-atom-row-ignore`,
// or any `wire:click*`, `x-on:click*` or `@click*` attribute: the checkbox and the actions cell carry one, so they keep their own click)
// and Ctrl or Cmd with a click are left alone. The tick is the checkbox's own click, so select-all mode and sticky selection behave as for
// a click on the box (that click lands on the box itself, which the guard skips, so it is not read again).
// What would open the row right after the last tick went is swallowed, not passed on: a second click of a double-click (`e.detail > 1`) and a
// click that ends a drag-select of the row's text (a selection that starts or ends in this row; one elsewhere on the page does not count)
// while rows are ticked. Each is stopped on a toggle row only, and does not tick.
$rowsToggle = (bool) $rowsToggleWhenSelected;
$rowsToggleTicked = '$wire._table?.checkboxes?.length || $wire._table?.select_all';
$rowsToggleInteractive = 'a, button, input, select, textarea, label, summary, [contenteditable], [role=button], [role=link], [role=menuitem], [role=checkbox], [role=switch], [tabindex], [data-atom-row-ignore]';
$rowsToggleGuard = "for (const n of e.composedPath()) { if (n === row) break; if (n.nodeType !== 1) continue; if (n.matches('$rowsToggleInteractive') || n.getAttributeNames().some((a) => ['wire:click', 'x-on:click', '@click'].some((p) => a.startsWith(p)))) return }";
$rowsToggleClick = $rowsToggle
    ? "(e) => { if (e.ctrlKey || e.metaKey) return; const row = e.composedPath().find((n) => n.nodeType === 1 && n.hasAttribute('data-atom-table-row')); const box = row?.querySelector(':scope > td > [data-atom-table-checkbox]'); if (!box || row.closest('[data-atom-table]') !== e.currentTarget) return; $rowsToggleGuard const ticked = !!($rowsToggleTicked); const sel = window.getSelection(); if (e.detail > 1 || (ticked && sel && !sel.isCollapsed && sel.rangeCount && (row.contains(sel.anchorNode) || row.contains(sel.focusNode)))) { e.stopPropagation(); e.preventDefault(); return } if (!ticked) return; e.stopPropagation(); e.preventDefault(); box.click() }"
    : '';

// the hint is built here, not in an `@if`, so a table without the prop prints exactly the bytes it did (an `@if` adds Livewire's block markers)
$rowsToggleHint = $rowsToggle ? '<span class="shrink-0 text-xs text-zinc-400" data-atom-table-rows-toggle-hint>'.e(t('atom::messages.untick-to-open-record')).'</span>' : '';

$rowsToggleAttributes = $rowsToggle ? ['x-on:click.capture' => $rowsToggleClick, 'data-atom-rows-toggle' => true] : [];

if (!$showSkeleton && !is_bool($empty)) {
    if ($paginate) $empty = !$paginate->total();
    else $empty = isset($rows) && !strip_tags($rows->toHtml());
}
@endphp

<div
{{ $attributes->merge(['x-data' => '{}', ...$rowsToggleAttributes])->class('group/table space-y-4') }}
x-on:table-filter:changed.window="{!! $onFilterChanged !!}"
data-atom-table>
    @if (isset($checked) && $checked->isNotEmpty())
        <template x-if="$wire._table.checkboxes.length || $wire._table.select_all" hidden>
            <div class="min-h-10 flex items-center gap-3" data-atom-table-checked>
                <div class="shrink-0 flex items-center gap-2 text-sm font-medium text-zinc-400">
                    <atom:icon.double-check class="size-5"/>
                    <div>
                        <span x-text="$wire._table.select_all ? {{ $total }} : $wire._table.checkboxes.length"></span> {{ t('atom::messages.selected') }}
                    </div>
                </div>{!! $rowsToggleHint !!}

                @if ($canSelectAll)
                    {{-- offer cross-page select-all once a subset is chosen, then a way back out --}}
                    <template x-if="!$wire._table.select_all && $wire._table.checkboxes.length < {{ $total }}" hidden>
                        <button type="button" wire:click="selectAllTableMatching" class="shrink-0 text-sm font-medium text-primary hover:underline" data-atom-table-select-all>
                            {{ t('atom::messages.select-all') }} {{ number_format($total) }}
                        </button>
                    </template>

                    <template x-if="$wire._table.select_all" hidden>
                        <button type="button" wire:click="resetTableCheckboxes" class="shrink-0 text-sm font-medium text-zinc-500 hover:underline">
                            {{ t('atom::messages.deselect-all') }}
                        </button>
                    </template>
                @endif

                @if ($stickySelection)
                    {{-- the batch is the thing being built, so it needs to be
                         reviewable: this lists the selection instead of the filtered
                         rows, ignoring the search that hid half of it. --}}
                    <button type="button" wire:click="toggleTableShowSelected" class="shrink-0 text-sm font-medium text-primary hover:underline" data-atom-table-show-selected>
                        <span x-show="!$wire._table.show_selected">{{ t('atom::messages.show-selected') }}</span>
                        <span x-show="$wire._table.show_selected" x-cloak>{{ t('atom::messages.show-all') }}</span>
                    </button>

                    {{-- part of the selection can be off-screen once it outlives a
                         filter, so the way out can't depend on finding the ticked
                         rows again. Hidden in select-all mode, which brings its own. --}}
                    <template x-if="!$wire._table.select_all" hidden>
                        <button type="button" wire:click="resetTableCheckboxes" class="shrink-0 text-sm font-medium text-zinc-500 hover:underline" data-atom-table-clear-selection>
                            {{ t('atom::messages.clear-selection') }}
                        </button>
                    </template>
                @endif

                <div {{ $checked->attributes->class('grow flex items-center gap-3') }}>
                    {{ $checked }}
                </div>
            </div>
        </template>
    @endif

    @if (isset($header) || $trashed)
        <template x-if="{!! $showHeader !!}" hidden>
            @isset ($header)
                <div {{ $header->attributes->class(['min-h-10', $header->attributes->get('class', 'flex flex-wrap items-center gap-3')]) }}>
                    {{ $header }}

                    @if ($trashed)
                        <div class="ml-auto shrink-0"><atom:table.trashed :variant="is_string($trashed) ? $trashed : 'archived'" /></div>
                    @endif
                </div>
            @else
                <div class="min-h-10 flex flex-wrap items-center gap-3">
                    <div class="ml-auto shrink-0"><atom:table.trashed :variant="is_string($trashed) ? $trashed : 'archived'" /></div>
                </div>
            @endisset
        </template>
    @endif
    
    <div class="relative">
        <div class="overflow-hidden rounded-lg bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-800 shadow-xs divide-y divide-zinc-200 dark:divide-zinc-700">
            <div class="relative overflow-x-auto">
                @if ($showSkeleton)
                    <div class="animate-pulse divide-y divide-zinc-200 dark:divide-zinc-700" data-atom-table-skeleton>
                        @for ($i = 0; $i < $skeletonRows; $i++)
                            <div class="py-4 px-4" data-atom-table-skeleton-row>
                                <atom:placeholder-bar size="{{ [45, 70, 55, 80, 50][$i % 5] }}%x10" />
                            </div>
                        @endfor
                    </div>
                @elseif ($empty)
                    <atom:empty />
                @else
                    <table class="min-w-full text-zinc-800 divide-y divide-zinc-200 dark:divide-zinc-700">
                        @if (isset($columns) && $columns->isNotEmpty())
                            <thead data-atom-table-columns>
                                <tr {{ $columns->attributes }}>
                                    {{ $columns }}
                                </tr>
                            </thead>
                        @endif

                        @if (isset($rows) && $rows->isNotEmpty())
                            <tbody {{ $rows->attributes->class(['divide-y divide-zinc-200 dark:divide-zinc-700']) }} data-atom-table-rows>
                                {{ $rows }}
                            </tbody>
                        @endif

                        @if (isset($footer) && $footer->isNotEmpty())
                            <tfoot {{ $footer->attributes }} data-atom-table-footer>
                                {{ $footer }}
                            </tfoot>
                        @endif
                    </table>
                @endif
            </div>

            @if ($paginate?->hasPages())
                <atom:table.pagination :paginate="$paginate" :max-rows="$maxRows" />
            @endif
        </div>

        {{-- The overlay is a sibling of the card, not a child of the table's scroll
             box, because the spinner inside it is sticky: sticky tracks the nearest
             scroll container, and both `overflow-hidden` (the card, for its rounded
             corners) and `overflow-x-auto` (the table, for wide columns) are scroll
             containers whose height never exceeds their content — so from inside
             either one the spinner has nothing to stick to and never moves.

             A consequence worth knowing: the veil now covers the pagination bar,
             which it did not when it lived inside the scroll box. Prev/next and
             rows-per-page are unclickable while a load is in flight.

             What holds this element down at rest is the `[wire:loading]` rule in
             resources/css/atom.css. Livewire ships the same rule, but only injects
             its stylesheet on a request that actually rendered a component — so a
             plain-Blade table on a Livewire-free page had nothing hiding it. Do NOT
             reach for the `hidden` attribute instead: Tailwind's Preflight hides
             `[hidden]` with `!important`, which outranks the inline display Livewire
             sets, and the overlay would then never appear at all.

             Targets are every atom-owned control that swaps the result set out.
             Search is deliberately absent: it spins in its own input instead
             (components/table/search.blade.php) and leaves the rows readable.
             Consumer-owned filter properties can't be named from here. --}}
        <div
        wire:loading.flex
        wire:target="gotoPage,nextPage,previousPage,_table.sort.column,_table.sort.direction,_table.max_rows,_table.show_trashed"
        class="absolute inset-0 z-10 justify-center rounded-lg bg-white/60 dark:bg-zinc-800/60"
        data-atom-table-loading>
            {{-- Two stacked constraints, because one is not enough. The strut is a
                 viewport-tall box capped to the table, so centring in it lands the
                 spinner in the middle of the visible slice of a long table, and in
                 the middle of a short one. But a sticky box can never leave its own
                 containing block, so where the table only partly overlaps the screen
                 the strut cannot reach the visible part — which is why the spinner
                 carries `top`/`bottom` of its own. It is small enough to move. --}}
            <div class="sticky top-0 h-dvh max-h-full flex items-center">
                <atom:icon.loading class="sticky top-4 bottom-4 size-6 text-zinc-500" />
            </div>
        </div>
    </div>
</div>

