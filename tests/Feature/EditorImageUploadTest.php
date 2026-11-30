<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Jiannius\Atom\Tests\Fixtures\TableFixture;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Livewire\Livewire;

/**
 * The editor toolbar uploads through `_editor.images`; `updatedAtomComponent()` swaps the uploads for
 * preview URL strings. A second upload on the same mounted component used to hand one of those strings
 * to `temporaryUrl()` (issue #296), because the toolbar appended instead of replacing.
 */
beforeEach(function () {
    Storage::fake(FileUploadConfiguration::disk());
    view()->share('errors', new ViewErrorBag);
});

/**
 * Store a fake image the way Livewire's upload endpoint does and return the signed hash for it.
 */
function editorUploadHash(string $name): string
{
    return (new FileUploadController)->validateAndStore([UploadedFile::fake()->image($name)], FileUploadConfiguration::disk())[0];
}

// documents the replace contract the toolbar relies on (append = false); it passes without the fix too
it('gives one fresh url for each upload when the toolbar replaces instead of appending', function () {
    $test = Livewire::test(TableFixture::class);

    $test->call('_finishUpload', '_editor.images', [editorUploadHash('one.png')], true, false)->assertOk();
    $first = $test->get('_editor.images');

    $test->call('_finishUpload', '_editor.images', [editorUploadHash('two.png')], true, false)->assertOk();
    $second = $test->get('_editor.images');

    expect($first)->toHaveCount(1)->each->toBeString()
        ->and($second)->toHaveCount(1)->each->toBeString()
        ->and($second[0])->not->toBe($first[0]);
});

it('ignores an entry in _editor.images that is not an upload', function () {
    // Livewire appends here, so the url string from the first upload meets the second upload:
    // this is the original 500 ("temporaryUrl() on string")
    $test = Livewire::test(TableFixture::class)
        ->upload('_editor.images', [UploadedFile::fake()->image('one.png')], true)
        ->assertOk();

    $first = $test->get('_editor.images');

    $test->upload('_editor.images', [UploadedFile::fake()->image('two.png')], true)->assertOk();

    expect($first)->toHaveCount(1)
        ->and($test->get('_editor.images'))->toHaveCount(1)->each->toBeString();
});

it('drops whatever a client sets on _editor.images that is not an upload', function ($value) {
    $test = Livewire::test(TableFixture::class)->set('_editor.images', $value)->assertOk();

    expect($test->get('_editor.images'))->toBe([]);
})->with([
    'a string' => ['https://example.test/a.png'],
    'a list of strings' => [['a', 'b']],
    'an array of arrays' => [[['x' => 1]]],
    'an int' => [5],
    'null' => [null],
]);

it('tells the browser to replace _editor.images on each upload', function () {
    $html = renderBlade('<atom:tiptap wire:model="body" />');

    // the 7th argument of uploadMultiple() is `append`
    expect($html)->toMatch('/uploadMultiple\(\'_editor\.images\'.*?this\.finish\(\),\s*false,?\s*\)/s');
});
