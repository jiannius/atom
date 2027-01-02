<?php

use Livewire\Livewire;

// #330: the `wire:key` an `<atom:action>` is drawn with stayed Livewire's "current key", which every nested component drawn after it takes into
// its own key. A child's key then held the action's label, and a changed label mounted the child again.

/** A page with a child component before and after `$blade`, whose actions read `$label`. */
function actionKeyPage(string $blade): \Livewire\Features\SupportTesting\Testable
{
    Livewire::component('action-key-child', new class extends \Livewire\Component {
        public function render()
        {
            return '<div>child</div>';
        }
    });

    $page = new class extends \Livewire\Component {
        use \Jiannius\Atom\Traits\WithTable;

        public static string $blade = '';

        public string $label = 'Start';

        public function render()
        {
            return '<div><livewire:action-key-child />'.static::$blade.'<livewire:action-key-child /></div>';
        }
    };

    $page::$blade = $blade;

    return Livewire::test($page::class);
}

beforeEach(fn () => view()->share('errors', new \Illuminate\Support\ViewErrorBag));

$action = '<atom:action wire:click="$refresh">{{ $label }}</atom:action>';
$rows = '<x-slot:rows><atom:table.row><atom:table.cell>x</atom:table.cell></atom:table.row></x-slot:rows>';

it('leaves the keys of later Livewire children alone when a label changes', function (string $blade) {
    $page = actionKeyPage($blade);
    $before = array_keys($page->snapshot['memo']['children']);

    // the action is drawn, with a key of its own from its label
    expect($before)->toHaveCount(2)
        ->and($page->html())->toContain('wire:key="atom-action-start"');

    $page->set('label', 'End');

    expect(array_keys($page->snapshot['memo']['children']))->toBe($before)
        // the action's own key still follows its label, which a morph matches it by
        ->and($page->html())->toContain('wire:key="atom-action-end"')
        ->and(implode(' ', $before))->not->toContain('atom-action');
})->with([
    'header, visible' => ['<atom:page.header title="T"><x-slot:actions>'.$action.'</x-slot:actions></atom:page.header>'],
    'header, primary' => ['<atom:page.header title="T"><x-slot:primary>'.$action.'</x-slot:primary></atom:page.header>'],
    'header, menu' => ['<atom:page.header title="T"><x-slot:menu>'.$action.'</x-slot:menu></atom:page.header>'],
    'toolbar' => ['<atom:table.toolbar><x-slot:actions>'.$action.'</x-slot:actions></atom:table.toolbar>'],
    'bulk' => ['<atom:table :empty="false"><x-slot:checked>'.$action.'</x-slot:checked>'.$rows.'</atom:table>'],
    'card' => ['<atom:card heading="C"><x-slot:actions>'.$action.'</x-slot:actions>body</atom:card>'],
    'panel' => ['<atom:panel heading="P"><x-slot:menu>'.$action.'</x-slot:menu>body</atom:panel>'],
    'row' => ['<atom:table.actions>'.$action.'</atom:table.actions>'],
]);

it('leaves a child in a keyed loop the key of its own row', function () {
    $page = actionKeyPage(<<<'BLADE'
        @foreach ([1, 2] as $row)
            <div wire:key="row-{{ $row }}">
                <atom:table.actions><atom:action wire:click="$refresh">{{ $label }}</atom:action></atom:table.actions>
                <livewire:action-key-child />
            </div>
        @endforeach
        BLADE);

    $keys = implode(' ', array_keys($page->snapshot['memo']['children']));

    expect($keys)->toContain('row-1', 'row-2')
        ->and($keys)->not->toContain('atom-action');
});
