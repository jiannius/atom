<?php

/**
 * Render a static table with a checked bar, with the given attributes on <atom:table> and on its `checked` slot.
 */
function stickyBarRender(string $attributes = '', string $tone = ''): string
{
    return renderBlade(<<<BLADE
        <atom:table :empty="false" {$attributes}>
            <x-slot:checked {$tone}><span>Bulk</span></x-slot:checked>

            <x-slot:rows>
                <atom:table.row><atom:table.cell>Jane</atom:table.cell></atom:table.row>
            </x-slot:rows>
        </atom:table>
    BLADE);
}

/**
 * The classes of the checked bar in a render.
 *
 * @return array<int, string>
 */
function stickyBarClasses(string $html): array
{
    return domClasses(domQuery($html, '//*[@data-atom-table-checked]')[0]);
}

$sticky = ['sticky', 'top-[var(--atom-shell-bar-h,0px)]', 'z-5'];

dataset('checked bar shapes', [
    'framed' => ['', '', [], ['bg-surface', 'rounded-panel', 'border', 'px-3.5', 'py-2']],
    'frameless' => ['frameless', '', ['border-b', 'px-3', 'py-2.5'], ['bg-surface']],
    'framed accent' => ['', 'tone="accent"', ['bg-accent-soft', 'rounded-panel', 'px-3.5', 'py-2'], []],
    'frameless accent' => ['frameless', 'tone="accent"', ['border-b', 'px-3', 'py-2.5', 'bg-accent-soft'], []],
]);

it('adds nothing to the checked bar without the prop', function (string $attributes, string $tone, array $own) {
    expect(stickyBarClasses(stickyBarRender($attributes, $tone)))->toBe(['min-h-10', 'flex', 'flex-wrap', 'items-center', 'gap-3', ...$own]);
})->with('checked bar shapes');

it('pins the checked bar on an opaque surface with sticky-checked-bar', function (string $attributes, string $tone, array $own, array $added) use ($sticky) {
    expect(stickyBarClasses(stickyBarRender("{$attributes} sticky-checked-bar", $tone)))
        ->toBe(['min-h-10', 'flex', 'flex-wrap', 'items-center', 'gap-3', ...$own, ...$sticky, ...$added]);
})->with('checked bar shapes');

it('renders the same bytes with :sticky-checked-bar="false" as with no prop', function (string $attributes, string $tone) {
    expect(stickyBarRender("{$attributes} :sticky-checked-bar=\"false\"", $tone))->toBe(stickyBarRender($attributes, $tone));
})->with('checked bar shapes');

it('does not leak the prop onto the table', function () {
    foreach (['sticky-checked-bar', ':sticky-checked-bar="false"'] as $prop) {
        $html = stickyBarRender($prop);

        expect($html)->not->toContain('sticky-checked-bar')->not->toContain('stickyCheckedBar');
    }
});
