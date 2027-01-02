<?php

use Illuminate\Support\Facades\Blade;

it('renders a search input with the enter-to-search handler', function () {
    view()->share('errors', new \Illuminate\Support\ViewErrorBag);
    $html = Blade::render('<atom:table.search wire:model="filters.search" />');

    expect($html)->toContain('data-atom-table-search')
        ->and($html)->toContain('keyup.enter')
        ->and($html)->toContain('filters.search');
});

// A bound search sits in the filter bar beside selects that chip, so it has to take
// part: report its text as a chip (on init, on Enter and on leaving the box) and empty itself
// when "Clear all" or its own chip asks. Without a binding there is no key to chip.
describe('filter bar', function () {
    beforeEach(fn () => view()->share('errors', new \Illuminate\Support\ViewErrorBag));

    it('reports a chip and listens for do-clear when it is bound with wire:model', function () {
        $html = renderBlade('<atom:table.search wire:model="filters.search" placeholder="Search customers" />');

        $wrapper = domQuery($html, '//*[@data-atom-table-search]')[0];
        $input = domQuery($html, '//*[@data-atom-table-search]//input')[0];

        // the wrapper owns the chip: it reports on init and on leaving the box, and clears on request
        expect($wrapper->getAttribute('x-data'))
            ->toContain('atom.tableFilter.set(')
            ->toContain('filters.search')
            ->toContain('Search customers')
            ->and($wrapper->getAttribute('x-init'))->toContain('emit()')
            ->and($wrapper->getAttribute('x-on:input.capture'))->toBe('typed = true')
            // leaving the box applies the search as Enter does; `change` is not listened to, Enter fires it too
            ->and($wrapper->getAttribute('x-on:focusout'))->toBe("if (leaving(\$event)) { sync(); \$dispatch('table-filter:changed'); \$wire.\$refresh() }")
            ->and($wrapper->hasAttribute('x-on:change'))->toBeFalse()
            ->and($wrapper->getAttribute('x-on:table-filter:do-clear.window'))
            ->toContain('atom.tableFilter.cleared(')
            ->toContain('filters.search')
            ->toContain('$wire.$refresh()')
            ->toContain("new Event('input'")
            ->toContain('table-filter:changed')
            // Enter reports the chip before it refreshes, if it was pressed in the box
            ->and($wrapper->getAttribute('x-on:keydown.enter.capture'))->toBe('pressed = true')
            ->and($input->getAttribute('x-on:keyup.enter.prevent'))
            ->toStartWith('if (pressed) { pressed = false; emit(); sync(); ')
            ->toContain('$wire.$refresh()');
    });

    it('names the chip by the placeholder without its trailing dots or whitespace', function () {
        foreach (['Search customers...' => 'Search customers', "Search customers\u{2026}" => 'Search customers', 'Search customers . ' => 'Search customers', 'Search' => 'Search', '...' => '...'] as $placeholder => $label) {
            $wrapper = domQuery(
                renderBlade('<atom:table.search wire:model="q" :placeholder="$placeholder" />', ['placeholder' => $placeholder]),
                '//*[@data-atom-table-search]',
            )[0];

            expect($wrapper->getAttribute('x-data'))->toContain(", '".$label."', {");
        }
    });

    it('follows its model with a watch when there is a wire:model, and has none for data-filter-key', function () {
        $bound = domQuery(renderBlade('<atom:table.search wire:model="filters.search" />'), '//*[@data-atom-table-search]')[0];
        $unbound = domQuery(renderBlade('<atom:table.search data-filter-key="filters.q" />'), '//*[@data-atom-table-search]')[0];

        expect($bound->getAttribute('x-data'))->toContain('$wire.$watch(')->toContain('filters.search')
            ->and($unbound->getAttribute('x-data'))->not->toContain('$watch');
    });

    it('ignores a deferred model while the user types, and follows a .live one', function () {
        $deferred = domQuery(renderBlade('<atom:table.search wire:model="filters.search" />'), '//*[@data-atom-table-search]')[0];
        $live = domQuery(renderBlade('<atom:table.search wire:model.live.debounce.300ms="filters.search" />'), '//*[@data-atom-table-search]')[0];

        expect($deferred->getAttribute('x-data'))
            ->toContain('!false && this.typed')
            ->and($live->getAttribute('x-data'))
            ->toContain('!true && this.typed');
    });

    it('treats a .live.enter model as one that has not sent what is typed', function () {
        $wrapper = domQuery(renderBlade('<atom:table.search wire:model.live.enter="filters.search" />'), '//*[@data-atom-table-search]')[0];

        expect($wrapper->getAttribute('x-data'))->toContain('!false && this.typed');
    });

    it('does not set a $parent model from the box, which Livewire cannot do from a child', function () {
        $wrapper = domQuery(renderBlade('<atom:table.search wire:model="$parent.search" />'), '//*[@data-atom-table-search]')[0];

        expect($wrapper->getAttribute('x-data'))->not->toContain('sync ()')
            ->and($wrapper->getAttribute('x-on:focusout'))->not->toContain('sync()')->toContain('$wire.$refresh()')
            ->and($wrapper->getAttribute('x-on:table-filter:do-clear.window'))->not->toContain('sync()');
    });

    it('takes its key from data-filter-key when there is no wire:model', function () {
        $wrapper = domQuery(
            renderBlade('<atom:table.search data-filter-key="filters.q" />'),
            '//*[@data-atom-table-search]',
        )[0];

        expect($wrapper->getAttribute('x-data'))->toContain('filters.q')
            ->and($wrapper->hasAttribute('x-on:table-filter:do-clear.window'))->toBeTrue()
            ->and($wrapper->getAttribute('x-on:focusout'))->toContain('$wire.$refresh()');
    });

    it('stays a plain enter-to-refresh box without a binding', function () {
        $html = renderBlade('<atom:table.search />');

        $wrapper = domQuery($html, '//*[@data-atom-table-search]')[0];
        $input = domQuery($html, '//*[@data-atom-table-search]//input')[0];

        expect($wrapper->hasAttribute('x-data'))->toBeFalse()
            ->and($wrapper->hasAttribute('x-init'))->toBeFalse()
            ->and($wrapper->hasAttribute('x-on:focusout'))->toBeFalse()
            ->and($wrapper->hasAttribute('x-on:input.capture'))->toBeFalse()
            ->and($wrapper->hasAttribute('x-on:table-filter:do-clear.window'))->toBeFalse()
            ->and($input->getAttribute('x-on:keyup.enter.prevent'))
            ->not->toContain('emit()')
            ->not->toContain('pressed')
            ->not->toContain('sync()')
            ->toContain('table-filter:changed')
            ->toContain('$wire.$refresh()')
            ->and($html)->not->toContain('atom.tableFilter');
    });
});

it('renders a scoped loading spinner that keeps rows visible', function () {
    view()->share('errors', new \Illuminate\Support\ViewErrorBag);
    $html = Blade::render('<atom:table.search wire:model="filters.search" />');

    expect($html)->toContain('wire:loading.flex')
        ->and($html)->toContain('data-atom-input-loading')
        ->and($html)->toContain('wire:target="$refresh"')
        ->and($html)->toContain('data-atom-table-search');
});

// Width and margin classes on the search are its size and place (`sm:w-96`): they sit on the element that carries
// data-atom-table-search, which the toolbar's 240px default reaches through :where() so it never outranks them. Any other
// class still styles the input, as it did before.
it('puts a width class on the search root, not on the input', function () {
    view()->share('errors', new \Illuminate\Support\ViewErrorBag);
    $html = Blade::render('<atom:table.search class="sm:w-96" placeholder="Search order number" />');

    expect(domClasses(domQuery($html, '//*[@data-atom-table-search]')[0]))->toContain('relative', 'sm:w-96')
        ->and(domClasses(domQuery($html, '//*[@data-atom-table-search]//input')[0]))->not->toContain('sm:w-96');
});

it('keeps a background or border class on the input and sends only the layout ones to the root', function () {
    view()->share('errors', new \Illuminate\Support\ViewErrorBag);
    $html = Blade::render('<atom:table.search class="bg-surface border-accent font-mono max-w-sm ms-auto" placeholder="Search" />');

    $root = domClasses(domQuery($html, '//*[@data-atom-table-search]')[0]);
    $input = domClasses(domQuery($html, '//*[@data-atom-table-search]//input')[0]);

    expect($root)->toContain('relative', 'max-w-sm', 'ms-auto')
        ->and($root)->not->toContain('bg-surface', 'border-accent', 'font-mono')
        ->and($input)->toContain('bg-surface', 'border-accent', 'font-mono')
        ->and($input)->not->toContain('max-w-sm', 'ms-auto');
});

it('takes a bound :class array: the width on the root, the rest on the input', function () {
    view()->share('errors', new \Illuminate\Support\ViewErrorBag);
    $html = Blade::render('<atom:table.search :class="[\'sm:w-96\' => true, \'bg-red-100\']" placeholder="Search" />');

    expect(domClasses(domQuery($html, '//*[@data-atom-table-search]')[0]))->toContain('relative', 'sm:w-96')
        ->and(domClasses(domQuery($html, '//*[@data-atom-table-search]')[0]))->not->toContain('bg-red-100')
        ->and(domClasses(domQuery($html, '//*[@data-atom-table-search]//input')[0]))->toContain('bg-red-100')
        ->and(domClasses(domQuery($html, '//*[@data-atom-table-search]//input')[0]))->not->toContain('sm:w-96');
});

it('gives the toolbar default width no specificity, so a class on the search wins', function () {
    $start = domQuery(renderBlade('<atom:table.toolbar>x</atom:table.toolbar>'), '//*[@data-atom-table-toolbar-start]')[0];

    expect(domClasses($start))->toContain('[:where(&_[data-atom-table-search])]:w-full', 'sm:[:where(&_[data-atom-table-search])]:w-60');
});
