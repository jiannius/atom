<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;

beforeEach(fn () => view()->share('errors', new ViewErrorBag));

/**
 * The table markup v3 printed before `rows-toggle-when-selected` existed, one golden per shape, so a table that does not use the option is
 * held byte for byte. `ATOM_WRITE_GOLDENS=1 vendor/bin/pest --filter=goldens` rewrites them: only ever against a tree where the table is
 * known to print what the last release printed.
 *
 * @return array<string, string> case name => template
 */
function tableGoldenCases(): array
{
    $columns = '<x-slot:columns><atom:table.column>Name</atom:table.column><atom:table.column align="right">Total</atom:table.column></x-slot:columns>';
    $boxColumns = '<x-slot:columns><atom:table.column checkbox>Select</atom:table.column><atom:table.column>Name</atom:table.column></x-slot:columns>';
    $checked = '<x-slot:checked><button type="button">Delete</button></x-slot:checked>';
    $header = '<x-slot:header><atom:table.search /></x-slot:header>';

    $boxRows = fn (string $rowAttrs = '') => '<x-slot:rows>'
        .'<atom:table.row '.$rowAttrs.'><atom:table.cell checkbox="1" /><atom:table.cell>Ada</atom:table.cell></atom:table.row>'
        .'<atom:table.row '.$rowAttrs.'><atom:table.cell checkbox="2" /><atom:table.cell>Grace</atom:table.cell></atom:table.row>'
        .'</x-slot:rows>';

    return [
        'plain' => '<atom:table>'.$columns.'<x-slot:rows><atom:table.row><atom:table.cell>Ada</atom:table.cell><atom:table.cell align="right">10</atom:table.cell></atom:table.row></x-slot:rows></atom:table>',
        'plain-header-footer' => '<atom:table>'.$header.$columns.'<x-slot:rows><atom:table.row><atom:table.cell>Ada</atom:table.cell><atom:table.cell>10</atom:table.cell></atom:table.row></x-slot:rows><x-slot:footer><tr><td>Total</td></tr></x-slot:footer></atom:table>',
        'checkboxes' => '<atom:table>'.$boxColumns.$boxRows().'</atom:table>',
        'checkboxes-checked-bar' => '<atom:table>'.$checked.$boxColumns.$boxRows().'</atom:table>',
        'checkboxes-checked-bar-header' => '<atom:table>'.$header.$checked.$boxColumns.$boxRows().'</atom:table>',
        'sticky-selection' => '<atom:table sticky-selection>'.$header.$checked.$boxColumns.$boxRows().'</atom:table>',
        'select-all' => '<atom:table select-all :paginate="$p">'.$checked.$boxColumns.$boxRows().'</atom:table>',
        'select-all-sticky' => '<atom:table select-all sticky-selection :paginate="$p">'.$header.$checked.$boxColumns.$boxRows().'</atom:table>',
        'trashed' => '<atom:table trashed>'.$checked.$boxColumns.$boxRows().'</atom:table>',
        'href-rows' => '<atom:table>'.$checked.$boxColumns.$boxRows('href="/items/1"').'</atom:table>',
        'href-navigate-rows' => '<atom:table>'.$checked.$boxColumns.$boxRows('href="/items/1" wire:navigate').'</atom:table>',
        'wire-click-rows' => '<atom:table>'.$checked.$boxColumns.$boxRows('wire:click="open(1)"').'</atom:table>',
        'x-click-rows' => '<atom:table>'.$checked.$boxColumns.$boxRows('x-on:click="go()"').'</atom:table>',
        'href-rows-no-checkbox' => '<atom:table>'.$columns.'<x-slot:rows><atom:table.row href="/items/1"><atom:table.cell>Ada</atom:table.cell><atom:table.cell>10</atom:table.cell></atom:table.row></x-slot:rows></atom:table>',
        'row-actions' => '<atom:table>'.$checked.$boxColumns.'<x-slot:rows><atom:table.row href="/items/1"><atom:table.cell checkbox="1" /><atom:table.cell>Ada</atom:table.cell><atom:table.actions><atom:menu.item>Edit</atom:menu.item></atom:table.actions></atom:table.row></x-slot:rows></atom:table>',
        'paginated' => '<atom:table :paginate="$p">'.$boxColumns.$boxRows().'</atom:table>',
        'skeleton' => '<atom:table skeleton>'.$columns.'</atom:table>',
        'empty' => '<atom:table :empty="true">'.$columns.'</atom:table>',
        'custom-attributes' => '<atom:table class="mt-4" id="orders" x-data="{ open: false }">'.$checked.$boxColumns.$boxRows('href="/items/1"').'</atom:table>',
    ];
}

function tableGoldenPath(string $name): string
{
    return __DIR__.'/../Fixtures/table-goldens/'.$name.'.html';
}

function renderTableGolden(string $template): string
{
    return renderBlade($template, ['p' => new LengthAwarePaginator([], 120, 50, 1, ['path' => '/items'])]);
}

describe('goldens: a table without rows-toggle-when-selected prints what it printed before', function () {
    foreach (tableGoldenCases() as $name => $template) {
        it("prints the recorded markup for: $name", function () use ($name, $template) {
            $html = renderTableGolden($template);

            if (getenv('ATOM_WRITE_GOLDENS')) {
                file_put_contents(tableGoldenPath($name), $html);
            }

            expect(file_exists(tableGoldenPath($name)))->toBeTrue()
                ->and($html)->toBe(file_get_contents(tableGoldenPath($name)));
        });
    }
});

/**
 * The option's own markup. The click behaviour is in tests/e2e/table-rows-toggle.spec.js; this holds what the markup says, and that a table
 * without the prop prints none of it.
 */

/** A table with a bulk bar and one row with a checkbox cell and an href, with or without the prop. */
function rowsToggleTable(string $attributes = ''): string
{
    return renderBlade(
        '<atom:table '.$attributes.'><x-slot:checked><button>Send</button></x-slot:checked><x-slot:rows><atom:table.row href="/x"><atom:table.cell checkbox="1" /></atom:table.row></x-slot:rows></atom:table>',
    );
}

/** One attribute of the table's root element, decoded. */
function rowsToggleRootAttribute(string $html, string $name): ?string
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
    $root = (new DOMXPath($dom))->query('//*[@data-atom-table]')->item(0);

    return $root->hasAttribute($name) ? $root->getAttribute($name) : null;
}

it('prints no listener, marker or hint without the prop', function () {
    $html = rowsToggleTable();

    expect(rowsToggleRootAttribute($html, 'x-on:click.capture'))->toBeNull()
        ->and($html)->not->toContain('data-atom-rows-toggle')
        ->and($html)->not->toContain('data-atom-table-rows-toggle-hint')
        ->and($html)->not->toContain('Untick all to open a record');
});

it('prints the same table for a false prop as for no prop', function () {
    expect(rowsToggleTable(':rows-toggle-when-selected="false"'))->toBe(rowsToggleTable());
});

it('prints the same row with or without the prop: nothing is added to a row', function () {
    $row = fn (string $attributes) => (string) str(rowsToggleTable($attributes))->after('<tbody')->before('</tbody>');

    expect($row('rows-toggle-when-selected'))->toBe($row(''));
});

it('puts one capture listener and a marker on the table root with the prop', function () {
    $html = rowsToggleTable('rows-toggle-when-selected');
    $listener = rowsToggleRootAttribute($html, 'x-on:click.capture');

    expect($html)->toContain('data-atom-rows-toggle')
        ->and($listener)->not->toBeNull()
        ->and($listener)->toContain('$wire._table?.checkboxes?.length || $wire._table?.select_all')
        ->and($listener)->toContain('e.ctrlKey || e.metaKey')
        ->and($listener)->toContain(':scope > td > [data-atom-table-checkbox]')
        ->and($listener)->toContain("hasAttribute('data-atom-table-row')")
        ->and($listener)->toContain('box.click()')
        ->and($listener)->toContain('e.detail > 1')
        ->and($listener)->toContain('row.contains(sel.anchorNode)')
        ->and(rowsToggleRootAttribute($html, 'x-data'))->toBe('{}');
});

it('leaves a click on a control inside the row to that control', function () {
    $listener = rowsToggleRootAttribute(rowsToggleTable('rows-toggle-when-selected'), 'x-on:click.capture');

    foreach (['a', 'button', 'input', 'select', 'textarea', 'label', 'summary', '[contenteditable]', '[role=button]', '[role=link]', '[role=menuitem]', '[role=checkbox]', '[role=switch]', '[tabindex]', '[data-atom-row-ignore]'] as $selector) {
        expect($listener)->toContain($selector);
    }

    expect($listener)->toContain("['wire:click', 'x-on:click', '@click']");
});

it('keeps a caller x-data on the root', function () {
    $html = rowsToggleTable('rows-toggle-when-selected x-data="{ open: false }"');

    expect(rowsToggleRootAttribute($html, 'x-data'))->toBe('{ open: false }')
        ->and(rowsToggleRootAttribute($html, 'x-on:click.capture'))->not->toBeNull();
});

it('says in the checked bar how to open a record again, through t()', function () {
    $html = rowsToggleTable('rows-toggle-when-selected');

    expect($html)->toContain('data-atom-table-rows-toggle-hint')
        ->and($html)->toContain('Untick all to open a record');

    app()->setLocale('xx');
    app('translator')->addLines(['messages.untick-to-open-record' => 'Translated hint'], 'xx', 'atom');

    expect(rowsToggleTable('rows-toggle-when-selected'))->toContain('Translated hint');
});

it('prints a translated hint escaped', function () {
    app()->setLocale('xx');
    app('translator')->addLines(['messages.untick-to-open-record' => '<b>Untick</b> & go'], 'xx', 'atom');

    $html = rowsToggleTable('rows-toggle-when-selected');

    expect($html)->toContain('&lt;b&gt;Untick&lt;/b&gt; &amp; go')
        ->and($html)->not->toContain('<b>Untick</b>');
});

it('adds only the listener, the marker and the hint to a table that opts in', function () {
    $strip = fn (string $html) => preg_replace(
        ['/ x-on:click\.capture="[^"]*"/', '/ data-atom-rows-toggle(="[^"]*")?/', '/<span class="shrink-0 text-xs text-zinc-400" data-atom-table-rows-toggle-hint>[^<]*<\/span>/'],
        '',
        $html,
    );

    expect($strip(rowsToggleTable('rows-toggle-when-selected')))->toBe(rowsToggleTable());
});

it('has the hint in the English lang file', function () {
    expect(trans('atom::messages.untick-to-open-record'))->toBe('Untick all to open a record');
});
