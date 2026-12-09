<?php

use Jiannius\Atom\Services\TableSort;
use Jiannius\Atom\Tests\Fixtures\Item;
use Jiannius\Atom\Tests\Fixtures\RawSortFixture;
use Jiannius\Atom\Tests\Fixtures\RawSortOtherFixture;
use Livewire\Component;
use Livewire\Livewire;

/**
 * Issue #317 — a signed `raw:` sort is accepted only by the component it was rendered for.
 *
 * The signature used to cover the expression and the app key alone, so a token minted by any table
 * (or by a view that renders `:sort` from a value the browser can set) was valid in every other
 * component. It now covers the component's class too; the expression is the column's identity.
 */

/**
 * The signed tokens a component prints on its column headers, keyed by their expression. The table
 * prints no header without a row, so the component renders over one that is gone again afterwards.
 *
 * @param class-string $component
 * @return array<string,string>
 */
function renderedRawSortTokens(string $component): array
{
    $item = Item::factory()->create();
    $html = Livewire::test($component)->html();
    $item->delete();

    preg_match_all("/sort: '(raw:[0-9a-f]{64}:[^']*)'/", html_entity_decode($html, ENT_QUOTES), $matches);

    $tokens = [];

    foreach (array_unique($matches[1]) as $token) {
        $tokens[substr($token, 69)] = $token;
    }

    return $tokens;
}

it('still sorts a declared raw: sort, through the token its own column printed', function () {
    Item::factory()->create(['amount' => 5, 'name' => 'b']);
    Item::factory()->create(['amount' => 1, 'name' => 'a']);
    Item::factory()->create(['amount' => 9, 'name' => 'c']);

    $tokens = renderedRawSortTokens(RawSortFixture::class);
    $test = Livewire::test(RawSortFixture::class);

    expect($tokens)->toHaveKeys(['amount * -1', 'name']);

    $test->set('_table.sort.column', $tokens['amount * -1'])
        ->set('_table.sort.direction', 'asc')
        ->assertOk();

    $names = withLivewireContext($test->instance(), fn ($c) => $c->items()->pluck('name')->all());

    expect($names)->toBe(['c', 'b', 'a']);
});

it('refuses a token that another component printed', function () {
    $tokens = renderedRawSortTokens(RawSortFixture::class);

    Livewire::test(RawSortOtherFixture::class)
        ->set('_table.sort.column', $tokens['amount * -1'])
        ->assertForbidden();
});

it('refuses it as part of a wholesale _table or _table.sort update too', function () {
    $tokens = renderedRawSortTokens(RawSortFixture::class);

    Livewire::test(RawSortOtherFixture::class)
        ->set('_table.sort', ['column' => $tokens['name'], 'direction' => 'asc'])
        ->assertForbidden();

    Livewire::test(RawSortOtherFixture::class)
        ->set('_table', [
            'sort' => ['column' => $tokens['name'], 'direction' => 'asc'],
            'checkboxes' => [], 'select_all' => false, 'max_rows' => 100, 'show_trashed' => false, 'show_selected' => false,
        ])
        ->assertForbidden();
});

it('applies no sort to a token another component printed that reached the state without the gate', function () {
    Item::factory()->create(['amount' => 9, 'name' => 'b']);
    Item::factory()->create(['amount' => 5, 'name' => 'c']);

    $tokens = renderedRawSortTokens(RawSortFixture::class);

    $test = Livewire::test(RawSortOtherFixture::class);

    // set from PHP: updatingAtomComponent() never fires, so toTable() has to refuse it by itself
    $test->instance()->_table['sort']['column'] = $tokens['amount * -1'];
    $test->instance()->_table['sort']['direction'] = 'asc';

    $names = withLivewireContext($test->instance(), fn ($c) => $c->items()->pluck('name')->all());

    expect($names)->toBe(['c', 'b']); // the default order (latest id), not amount * -1
});

it('refuses one column\'s signature carried onto another column\'s expression', function () {
    $tokens = renderedRawSortTokens(RawSortFixture::class);

    // the mac of the `amount * -1` column with the expression of the `name` column
    $forged = 'raw:'.substr($tokens['amount * -1'], 4, 64).':name';

    Livewire::test(RawSortFixture::class)
        ->set('_table.sort.column', $forged)
        ->assertForbidden();

    // a column's own token is not another column's
    expect($tokens['amount * -1'])->not->toBe($tokens['name']);
});

it('refuses a token signed the old way, over the expression alone', function () {
    $expression = 'amount * -1';
    $old = 'raw:'.hash_hmac('sha256', $expression, (string) config('app.key')).':'.$expression;

    Livewire::test(RawSortFixture::class)
        ->set('_table.sort.column', $old)
        ->assertForbidden();
});

it('refuses a token signed under another scheme version, even over the same component and expression', function () {
    $expression = 'amount * -1';
    $key = (string) config('app.key');

    $unversioned = 'raw:'.hash_hmac('sha256', RawSortFixture::class."\0".$expression, $key).':'.$expression;
    $v1 = 'raw:'.hash_hmac('sha256', 'table-sort:v1|'.RawSortFixture::class."\0".$expression, $key).':'.$expression;

    Livewire::test(RawSortFixture::class)->set('_table.sort.column', $unversioned)->assertForbidden();
    Livewire::test(RawSortFixture::class)->set('_table.sort.column', $v1)->assertForbidden();

    // the token a column prints today is accepted
    Livewire::test(RawSortFixture::class)
        ->set('_table.sort.column', TableSort::sign($expression, RawSortFixture::class))
        ->assertOk();
});

it('refuses an old-scheme signature turned into a new one by signing the new scheme\'s own input', function () {
    // The old scheme signed the expression under the app key itself, and a view that signs a
    // browser-chosen value could be made to sign any string: one that reads like the new scheme's
    // input (scheme, class, NUL, expression) must not come out as a valid new-scheme token.
    $evil = 'id; select 1';
    $input = 'table-sort:v2|'.RawSortFixture::class."\0".$evil;
    $forged = 'raw:'.hash_hmac('sha256', $input, (string) config('app.key')).':'.$evil;

    expect(TableSort::isUnsafeFromClient($forged, RawSortFixture::class))->toBeTrue()
        ->and(TableSort::expression($forged, RawSortFixture::class))->toBeNull();

    Livewire::test(RawSortFixture::class)->set('_table.sort.column', $forged)->assertForbidden();
});

it('does not hand out the signing key through one old-scheme signature', function () {
    // The old scheme signed any string under the app key. The new scheme's key must not be a value
    // that could be: hmac(app.key, 'table-sort:v2|') was one, so signing that string the old way
    // and using it as the key forged any new token offline.
    $appKey = (string) config('app.key');
    $evil = 'id; select 1';
    $input = 'table-sort:v2|'.RawSortFixture::class."\0".$evil;

    foreach (['table-sort:v2|', 'table-sort:v2', 'atom:table-sort:v2', 'table-sort'] as $signedTheOldWay) {
        $leakedKey = hash_hmac('sha256', $signedTheOldWay, $appKey, true);
        $forged = 'raw:'.hash_hmac('sha256', $input, $leakedKey).':'.$evil;

        expect(TableSort::isUnsafeFromClient($forged, RawSortFixture::class))->toBeTrue()
            ->and(TableSort::expression($forged, RawSortFixture::class))->toBeNull();
    }

    Livewire::test(RawSortFixture::class)
        ->set('_table.sort.column', 'raw:'.hash_hmac('sha256', $input, hash_hmac('sha256', 'table-sort:v2|', $appKey, true)).':'.$evil)
        ->assertForbidden();
});

it('ties a single-file component (an anonymous class) to its Livewire name, not to its PHP class name', function () {
    // PHP numbers an anonymous class by how many were compiled before it in the request, so
    // the render and the update of one page can disagree on get_class()
    $renderTime = new class extends Component {};
    $updateTime = new class extends Component {};
    $renderTime->setName('pages::users');
    $updateTime->setName('pages::users');

    $other = new class extends Component {};
    $other->setName('pages::orders');

    $unnamed = new class extends Component {};

    expect(get_class($renderTime))->not->toBe(get_class($updateTime))
        ->and(TableSort::componentOf($renderTime))->toBe(TableSort::componentOf($updateTime))
        ->and(TableSort::componentOf($other))->not->toBe(TableSort::componentOf($renderTime))
        ->and(TableSort::componentOf($unnamed))->toBe('')
        ->and(TableSort::componentOf(null))->toBe('')
        ->and(TableSort::componentOf(new RawSortFixture))->toBe(RawSortFixture::class);

    // no component (outside Livewire, or an unnamed anonymous one) is no identity: nothing verifies
    $noComponent = TableSort::sign('amount', '');

    expect(TableSort::isUnsafeFromClient($noComponent, ''))->toBeTrue()
        ->and(TableSort::expression($noComponent, ''))->toBeNull();

    $signed = TableSort::sign('amount', TableSort::componentOf($renderTime));

    expect(TableSort::isUnsafeFromClient($signed, TableSort::componentOf($updateTime)))->toBeFalse()
        ->and(TableSort::isUnsafeFromClient($signed, TableSort::componentOf($other)))->toBeTrue();
});

it('ignores an old-format token already in the page state: no sort, no error', function () {
    Item::factory()->create(['amount' => 9, 'name' => 'b']);
    Item::factory()->create(['amount' => 5, 'name' => 'c']);

    $expression = 'amount * -1';

    $test = Livewire::test(RawSortFixture::class);
    $test->instance()->_table['sort']['column'] = 'raw:'.hash_hmac('sha256', $expression, (string) config('app.key')).':'.$expression;
    $test->instance()->_table['sort']['direction'] = 'asc';

    $names = withLivewireContext($test->instance(), fn ($c) => $c->items()->pluck('name')->all());

    expect($names)->toBe(['c', 'b']);

    $test->call('$refresh')->assertOk();
});

it('still refuses an unsigned raw: sort from the client and leaves a plain column alone', function () {
    Livewire::test(RawSortFixture::class)
        ->set('_table.sort.column', 'raw:amount')
        ->assertForbidden();

    Item::factory()->create(['amount' => 5, 'name' => 'b']);
    Item::factory()->create(['amount' => 1, 'name' => 'a']);

    $test = Livewire::test(RawSortFixture::class)
        ->set('_table.sort.column', 'amount')
        ->set('_table.sort.direction', 'asc')
        ->assertOk();

    $names = withLivewireContext($test->instance(), fn ($c) => $c->items()->pluck('name')->all());

    expect($names)->toBe(['a', 'b']);
});
