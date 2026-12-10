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

it('changes nothing in the whole render but the bar\'s classes and the scroll margin in the table', function (string $attributes, string $tone, array $own, array $added) use ($sticky) {
    $off = stickyBarRender($attributes, $tone);
    $on = stickyBarRender("{$attributes} sticky-checked-bar", $tone);

    expect($off)->not->toContain('scroll-mt')->not->toContain('z-5')
        ->toContain('<table class="min-w-full text-fg divide-y divide-border">');

    // taking exactly what the prop adds out of its render gives the render without it, byte for byte
    $stripped = str_replace([' '.implode(' ', [...$sticky, ...$added]), ' [&amp;_*]:scroll-mt-40'], '', $on);

    expect($stripped)->toBe($off);
})->with('checked bar shapes');

// focus going back up the table must not end under the stuck bar
it('gives what is inside the table a top scroll margin with sticky-checked-bar', function () {
    $table = domQuery(stickyBarRender('sticky-checked-bar'), '//table')[0];

    expect(domClasses($table))->toContain('[&_*]:scroll-mt-40');
});

it('adds no scroll margin where there is no checked bar to hide under', function () {
    $html = renderBlade('<atom:table :empty="false" sticky-checked-bar><x-slot:rows><atom:table.row><atom:table.cell>Jane</atom:table.cell></atom:table.row></x-slot:rows></atom:table>');

    expect($html)->not->toContain('scroll-mt')->not->toContain('data-atom-table-checked');
});

// The cases above compare this tree with itself, so they cannot see a byte the change adds to every table. These files under
// tests/Fixtures/golden were recorded with the table component from before the prop existed. To record a new case, run with
// GOLDEN_RECORD=1 on a tree known to print what the last release printed; never re-record an existing one to make this pass.
it('prints a table without the prop as it did before the prop existed, byte for byte', function (string $name, string $attributes, string $tone) {
    $html = renderBlade(<<<BLADE
        <atom:table :empty="false" {$attributes}>
            <x-slot:checked {$tone}><atom:button size="sm">Send</atom:button></x-slot:checked>

            <x-slot:columns>
                <atom:table.column checkbox />
                <atom:table.column>Name</atom:table.column>
            </x-slot:columns>

            <x-slot:rows>
                <atom:table.row><atom:table.cell :checkbox="1" /><atom:table.cell>Jane</atom:table.cell></atom:table.row>
            </x-slot:rows>
        </atom:table>
    BLADE);
    $file = __DIR__.'/../Fixtures/golden/'.$name.'.html';

    if (getenv('GOLDEN_RECORD') && ! is_file($file)) {
        file_put_contents($file, rtrim($html));
    }

    expect(is_file($file))->toBeTrue('no golden file for '.$name)
        ->and(rtrim($html))->toBe(rtrim(file_get_contents($file)));
})->with([
    ['checked-bar-framed', '', ''],
    ['checked-bar-frameless', 'frameless', ''],
    ['checked-bar-framed-accent', '', 'tone="accent"'],
    ['checked-bar-frameless-accent', 'frameless', 'tone="accent"'],
]);

it('does not leak the prop onto the table', function () {
    foreach (['sticky-checked-bar', ':sticky-checked-bar="false"'] as $prop) {
        $html = stickyBarRender($prop);

        expect($html)->not->toContain('sticky-checked-bar')->not->toContain('stickyCheckedBar');
    }
});
