<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Jiannius\Atom\Services\JobProgress;
use Jiannius\Atom\Services\JobProgressStore;
use App\Actions\Spy;
use Jiannius\Atom\Tests\Fixtures\ComponentHelpersFixture;
use Jiannius\Atom\Tests\Fixtures\HookNamedPropertiesFixture;
use Jiannius\Atom\Tests\Fixtures\IslandTableFixture;
use Jiannius\Atom\Tests\Fixtures\RenderThrowsFixture;
use Jiannius\Atom\Tests\Fixtures\TraitGuardActionFixture;
use Jiannius\Atom\Tests\Fixtures\TraitGuardChildFixture;
use Jiannius\Atom\Tests\Fixtures\TraitGuardParentFixture;
use Jiannius\Atom\Tests\Fixtures\TraitGuardTableChildFixture;
use Jiannius\Atom\Traits\WithBreadcrumbs;
use Jiannius\Atom\Traits\WithEditor;
use Jiannius\Atom\Traits\WithJobProgress;
use Jiannius\Atom\Tests\Fixtures\JobProgressFixture;
use Jiannius\Atom\Traits\WithRecaptcha;
use Jiannius\Atom\Traits\WithTable;
use Livewire\Component;
use Livewire\Drawer\Utils;
use Livewire\Livewire;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Mechanisms\HandleComponents\HandleComponents;
use Livewire\WithPagination;

/**
 * The atom traits are mixed into every consuming app's Livewire components, and a
 * class method silently beats a trait method of the same name — no error, the
 * feature behind it just stops working. So the set of names each trait occupies
 * is API: adding one is a decision, not a side effect of writing a helper.
 *
 * If this fails, the name may well be fine to add — update the list here and the
 * places that document it (README "Names the traits occupy", and the Boost
 * guidelines, which propagate into every host app's CLAUDE.md).
 *
 * Reflection flattens `use`d traits into the declaring class, so WithEditor's list
 * includes what WithFileUploads brings along.
 */
function publicNamesOf(string $class): array
{
    return collect((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC))
        ->map(fn ($method) => $method->getName())
        ->sort()
        ->values()
        ->all();
}

/** The helpers that are macros on Livewire\Component rather than trait methods. */
const COMPONENT_MACROS = ['toast', 'modal', 'alert', 'confirm', 'command', 'wirekey', 'action'];

it('WithTable occupies only the names it documents', function () {
    expect(publicNamesOf(WithTable::class))->toBe([   // getPage .. setPage (less atom's) are Livewire's WithPagination, which the trait uses
        'clearTableSelectAll',
        'getPage',
        'getTableCheckboxes',
        'gotoPage',
        'isTableSelectAll',
        'isTableShowSelected',
        'isTableShowTrashed',
        'nextPage',
        'previousPage',
        'queryStringHandlesPagination',
        'resetPage',
        'resetTableCheckboxes',
        'selectAllTableMatching',
        'setPage',
        'tableRowsQuery',
        'tableSelection',
        'tableSelectionQuery',
        'toggleTableShowSelected',
        'updatedWithTable',
    ]);
});

it('WithBreadcrumbs, WithRecaptcha and WithEditor occupy only the names they document', function () {
    expect(publicNamesOf(WithBreadcrumbs::class))->toBe(['mountWithBreadcrumbs']);
    expect(publicNamesOf(WithRecaptcha::class))->toBe(['verifyRecaptcha']);
    expect(publicNamesOf(WithEditor::class))->toBe([
        // WithFileUploads
        '_finishUpload',
        '_removeUpload',
        '_startUpload',
        '_uploadErrored',

        // atom
        'updatedWithEditor',
    ]);
});

it('WithJobProgress occupies no public name at all: its two helpers are protected', function () {
    // a public jobProgress() is $wire.jobProgress('x') in every browser, and Livewire sends the return value back: the result file's path
    expect(publicNamesOf(WithJobProgress::class))->toBe([]);

    foreach (['jobProgress', 'forgetJobProgress'] as $name) {
        expect((new ReflectionMethod(WithJobProgress::class, $name))->isProtected())->toBeTrue("{$name} must be protected");
    }
});

it('keeps the old aggregate trait gone', function () {
    expect(trait_exists('Jiannius\Atom\Traits\AtomComponent'))->toBeFalse();
});

/**
 * The short helpers are documented as safe for a host component to shadow, which
 * is only true while atom never calls them on the component itself: shadowing one
 * then swaps out sugar the host was calling anyway, rather than breaking machinery
 * the host can't see. The moment something in the package starts calling
 * `$this->toast(...)`, that promise is void — so pin it.
 */
it('never calls its own host-facing helpers, so shadowing them stays harmless', function () {
    // glob()'s ** matches a single level in PHP, which would quietly skip the
    // deeper components — walk the trees instead
    $walk = function (string $dir, string $suffix) {
        $files = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if (str_ends_with($file->getFilename(), $suffix)) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    };

    $files = collect([
        ...$walk(__DIR__.'/../../src', '.php'),
        ...$walk(__DIR__.'/../../components', '.blade.php'),
    ])->reject(fn ($path) => str_contains($path, '/src/Commands/'));   // console Commands have their own confirm()

    // a walk that finds nothing would pass every assertion below it
    expect($files->count())->toBeGreaterThan(300);

    $helpers = ['modal', 'command', 'toast', 'alert', 'confirm', 'action', 'wirekey', 'verifyRecaptcha', 'jobProgress', 'forgetJobProgress'];

    foreach ($files as $path) {
        $contents = file_get_contents($path);

        foreach ($helpers as $helper) {
            expect($contents)->not->toContain(
                '$this->'.$helper.'(',
                basename($path).' calls $this->'.$helper.'() — that name is documented as safe for a host to shadow',
            );
        }
    }
});

it('claims no name a host component is likely to want for its own data', function () {
    // the computed property feeding <atom:table :paginate="..."> is the host's to
    // name — atom must never define or look for one of these
    foreach ([WithTable::class, WithBreadcrumbs::class, WithEditor::class, WithRecaptcha::class, WithJobProgress::class] as $trait) {
        $reflection = new ReflectionClass($trait);

        foreach (['items', 'rows', 'records', 'data', 'results', 'list', 'query', 'filters'] as $name) {
            expect($reflection->hasMethod($name))->toBeFalse("{$trait} must not define {$name}()");
            expect($reflection->hasProperty($name))->toBeFalse("{$trait} must not declare \${$name}");
        }
    }
});

it('declares its own state under an underscore prefix, one bucket per trait', function () {
    $state = fn (string $trait) => collect((new ReflectionClass($trait))->getProperties())
        ->map(fn ($property) => $property->getName())
        ->all();

    expect($state(WithTable::class))->toBe(['_table', '_tableTrashed', 'paginators']);   // _tableTrashed: locked, set by the trashed toggle; paginators: Livewire's WithPagination
    expect($state(WithBreadcrumbs::class))->toBe(['_breadcrumbs']);
    expect($state(WithEditor::class))->toBe(['_editor']);
    expect($state(WithRecaptcha::class))->toBe(['_recaptcha']);
    expect($state(WithJobProgress::class))->toBe([]);   // no state at all: nothing a client could write
});

/**
 * Livewire exposes every public, non-static method a component declares, and
 * reflection reports a trait method's declaring class as the USING class — so a
 * public trait method is callable from the browser as $wire.<name>() on every
 * component in every host app. The helpers are therefore macros, which the
 * reflected list never contains.
 *
 * action() forwards to the unrestricted Atom::action(), which honours a
 * caller-controlled `method` param: the hole v3.19.0 closed on POST /atom/action
 * (WebAction contract, method stripped, authorize() honoured), had it stayed
 * open through Livewire.
 */
it('registers every helper as a macro on Livewire\Component, not as a trait method', function () {
    foreach (COMPONENT_MACROS as $name) {
        expect(Component::hasMacro($name))->toBeTrue("{$name} must be a macro");

        foreach ([WithTable::class, WithBreadcrumbs::class, WithEditor::class, WithRecaptcha::class, WithJobProgress::class] as $trait) {
            expect((new ReflectionClass($trait))->hasMethod($name))->toBeFalse("{$trait} must not declare {$name}()");
        }
    }
});

it('keeps every helper macro off the browser-callable surface, whatever traits are used', function () {
    $combinations = [
        new class extends Component {},
        new class extends Component { use WithTable; },
        new class extends Component { use WithTable, WithPagination; },
        new class extends Component { use WithBreadcrumbs, WithEditor, WithRecaptcha; },
        new ComponentHelpersFixture,
        new class extends Component { use WithJobProgress; },
        new JobProgressFixture,
    ];

    foreach ($combinations as $component) {
        $surface = Utils::getPublicMethodsDefinedBySubClass($component);

        foreach ([...COMPONENT_MACROS, 'jobProgress', 'forgetJobProgress'] as $name) {
            expect($surface)->not->toContain($name);
        }
    }
});

it('puts the table methods on the browser surface only with WithTable', function () {
    $tableMethods = ['resetTableCheckboxes', 'clearTableSelectAll', 'selectAllTableMatching', 'toggleTableShowSelected', 'tableSelection', 'tableRowsQuery'];

    $without = Utils::getPublicMethodsDefinedBySubClass(new class extends Component { use WithPagination, WithEditor, WithBreadcrumbs, WithRecaptcha; });
    $with = Utils::getPublicMethodsDefinedBySubClass(new class extends Component { use WithTable; });

    foreach ($tableMethods as $name) {
        expect($without)->not->toContain($name);
        expect($with)->toContain($name);
    }
});

it('refuses a browser call to any helper macro with a real update request', function (string $name) {
    $test = Livewire::test(ComponentHelpersFixture::class);

    expect(fn () => $test->call($name, 'x'))->toThrow(MethodNotFoundException::class);
})->with(COMPONENT_MACROS);

it('refuses a crafted calls payload naming a helper macro, and nothing runs', function () {
    // the refusal is asserted on the response body, which hides the message unless debug is on
    config(['app.debug' => true]);

    $test = Livewire::test(ComponentHelpersFixture::class);

    foreach (COMPONENT_MACROS as $name) {
        Spy::$ran = 0;

        $params = $name === 'action' ? ['spy', ['method' => 'handle']] : ['x'];

        $response = $this->withHeaders(['X-Livewire' => 'true'])->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => json_encode($test->snapshot),
                'updates' => [],
                'calls' => [['method' => $name, 'params' => $params, 'metadata' => []]],
            ]],
        ]);

        // refused by Livewire's own allow-list, before the macro could be reached
        expect($response->status())->toBeGreaterThanOrEqual(400);
        expect($response->getContent())->toContain("Public method [{$name}] not found");
        expect($response->getContent())->not->toContain('atom-toast-show');
        expect(Spy::$ran)->toBe(0, "{$name} must not have run an action");
    }
});

it('runs an action only from PHP, and the spy proves the browser path never reaches it', function () {
    Spy::$ran = 0;

    Livewire::test(ComponentHelpersFixture::class)->call('runSpy')->assertSet('result', ['ran' => 'spy']);

    expect(Spy::$ran)->toBe(1);
});

it('still lets the same component call its helpers from PHP', function () {
    $test = Livewire::test(ComponentHelpersFixture::class)
        ->call('notify')
        ->assertDispatched('atom-toast-show');

    $test->call('runAction')->assertSet('result', ['ran' => 'secret']);
});

it('binds $this to the component inside a macro, so action() can skip the render', function () {
    $test = Livewire::test(ComponentHelpersFixture::class)->call('runAction');

    // action() called skipRender() on the component: no html in the response
    expect($test->effects)->not->toHaveKey('html');
});

it('resolves helpers from a Blade view through $this', function () {
    Livewire::test(ComponentHelpersFixture::class)
        ->assertSeeHtml(md5(json_encode(['row', 0])));
});

it('lets a class method of the same name win over the macro', function () {
    $component = new class extends Component {
        public function toast(...$args): string
        {
            return 'host';
        }
    };

    expect($component->toast('x'))->toBe('host');
});

/**
 * A component that renders something needing a trait it does not use fails with a
 * message naming the trait and the class, instead of a silent dead control.
 */
it('renders a plain <atom:table> (columns, rows, a header) without WithTable, and names the trait for the checked bar', function () {
    $plain = new class extends Component {
        public function render()
        {
            return '<div><atom:table>
                <x-slot:header><span>Heading</span></x-slot:header>
                <x-slot:columns><atom:table.column>Name</atom:table.column></x-slot:columns>
                <x-slot:rows><atom:table.row><atom:table.cell>Ada</atom:table.cell></atom:table.row></x-slot:rows>
            </atom:table></div>';
        }
    };

    $html = Livewire::test($plain::class)->assertSee('Ada')->html();

    // the header's x-show reads _table, which a static table does not have
    expect($html)->toContain('!$wire._table?.checkboxes?.length')->not->toContain('x-show="!$wire._table.checkboxes');

    $checked = new class extends Component {
        public function render()
        {
            return '<div><atom:table><x-slot:checked>Delete</x-slot:checked><x-slot:rows></x-slot:rows></atom:table></div>';
        }
    };

    expect(fn () => Livewire::test($checked::class))
        ->toThrow(Exception::class, 'needs the WithTable trait: add `use \Jiannius\Atom\Traits\WithTable;` to '.$checked::class);

    $withTrait = new class extends Component {
        use WithTable;

        public function render()
        {
            return '<div><atom:table><x-slot:checked>Delete</x-slot:checked><x-slot:rows></x-slot:rows></atom:table></div>';
        }
    };

    Livewire::test($withTrait::class)->assertSee('Delete');
});

it('names WithTable for each table part that reads _table', function (string $blade) {
    $component = new class($blade) extends Component {
        public static string $blade = '';

        public function __construct(string $blade = '') { if ($blade) { static::$blade = $blade; } }

        public function render() { return '<div>'.static::$blade.'</div>'; }
    };

    $component::$blade = $blade;

    expect(fn () => Livewire::test($component::class))->toThrow(Exception::class, 'WithTable');
})->with([
    'column with sort' => '<table><thead><tr><atom:table.column sort="name">Name</atom:table.column></tr></thead></table>',
    'column with checkbox' => '<table><thead><tr><atom:table.column checkbox /></tr></thead></table>',
    'cell with checkbox' => '<table><tbody><tr><atom:table.cell checkbox="1" /></tr></tbody></table>',
    'trashed toggle' => '<atom:table.trashed />',
]);

it('lets a component that uses only WithTable page a table, and keeps working beside WithPagination', function () {
    $component = new class extends Component {
        use WithTable;

        public function render()
        {
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator([1], 200, 10, $this->getPage());

            return view('atom-test::trait-guard-pager', ['paginate' => $paginator]);
        }
    };

    Livewire::test($component::class)->assertSee('wire:click', false)->call('gotoPage', 2)->assertSetStrict('paginators.page', 2);

    $both = new class extends Component {
        use WithPagination, WithTable;

        public function render()
        {
            return view('atom-test::trait-guard-pager', ['paginate' => new \Illuminate\Pagination\LengthAwarePaginator([1], 200, 10, $this->getPage())]);
        }
    };

    Livewire::test($both::class)->call('nextPage')->assertSetStrict('paginators.page', 2);
});

it('names WithTable for a paginated table in a component that has neither trait', function () {
    $component = new class extends Component {
        public function render()
        {
            return view('atom-test::trait-guard-pager', ['paginate' => new \Illuminate\Pagination\LengthAwarePaginator([1], 200, 10, 1)]);
        }
    };

    expect(fn () => Livewire::test($component::class))->toThrow(Exception::class, 'needs the WithTable trait');
});

it('names WithPagination and the component when <atom:pagination> is rendered without it', function () {
    $component = new class extends Component {
        public function render()
        {
            return '<div><atom:pagination :paginator="new \Illuminate\Pagination\LengthAwarePaginator([1], 200, 10, 1)" /></div>';
        }
    };

    expect(fn () => Livewire::test($component::class))
        ->toThrow(Exception::class, '<atom:pagination> needs the WithPagination trait: add `use \Livewire\WithPagination;` to '.$component::class);

    $paged = new class extends Component {
        use WithPagination;

        public function render()
        {
            return '<div><atom:pagination :paginator="new \Illuminate\Pagination\LengthAwarePaginator([1], 200, 10, 1)" /></div>';
        }
    };

    Livewire::test($paged::class)->assertSee('wire:click', false);
});

it('does not ask for WithPagination when <atom:pagination> is rendered outside a Livewire component', function () {
    $html = Blade::render('<atom:pagination :paginator="$p" />', ['p' => new \Illuminate\Pagination\LengthAwarePaginator([1], 200, 10, 1)]);

    expect($html)->toContain('<nav');
});

it('does not complain about a table outside a Livewire component', function () {
    expect(Blade::render('<atom:table><x-slot:checked>Act</x-slot:checked><x-slot:rows></x-slot:rows></atom:table>'))->toContain('data-atom-table');
});

it('names WithEditor for the tiptap image toolbar, and WithRecaptcha for <atom:form recaptcha>', function () {
    $toolbar = new class extends Component {
        public function render() { return '<div><atom:tiptap.toolbar.image /></div>'; }
    };
    $form = new class extends Component {
        public function render() { return '<div><atom:form recaptcha wire:submit="save">x</atom:form></div>'; }
    };

    expect(fn () => Livewire::test($toolbar::class))->toThrow(Exception::class, 'needs the WithEditor trait');
    expect(fn () => Livewire::test($form::class))->toThrow(Exception::class, 'needs the WithRecaptcha trait');
});

it('names WithBreadcrumbs when a component defines breadcrumbs() without it', function () {
    $component = new class extends Component {
        public function breadcrumbs($breadcrumbs) { return $breadcrumbs->home('Home', '/'); }

        public function render() { return '<div></div>'; }
    };

    expect(fn () => Livewire::test($component::class))
        ->toThrow(Exception::class, 'defines breadcrumbs() but nothing calls it: add `use \Jiannius\Atom\Traits\WithBreadcrumbs;`');
});

it('lets a component with every trait render all of it', function () {
    Livewire::test(ComponentHelpersFixture::class)->assertOk();
});

it('echoes an editor image upload back as temporary preview urls', function () {
    \Illuminate\Support\Facades\Storage::fake('local');
    config()->set('livewire.temporary_file_upload.disk', 'local');

    $test = Livewire::test(ComponentHelpersFixture::class)
        ->set('_editor.images', [\Illuminate\Http\UploadedFile::fake()->image('a.jpg')]);

    $images = $test->get('_editor.images');

    expect($images)->toHaveCount(1);
    expect($images[0])->toBeString()->toContain('preview-file');
});

/**
 * What the toolbar's `uploadMultiple()` sends: the upload goes through _startUpload and the upload
 * endpoint, then _finishUpload with the browser's `append` flag (Livewire's Testable::upload() cannot
 * send it: it always appends).
 */
function uploadEditorImage(\Livewire\Features\SupportTesting\Testable $test, string $name, bool $append): void
{
    $file = \Illuminate\Http\UploadedFile::fake()->image($name);

    $test->call('_startUpload', '_editor.images', [['name' => $name, 'size' => $file->getSize(), 'type' => $file->getMimeType()]], true);

    \Livewire\Features\SupportFileUploads\FileUploadConfiguration::storage(); // fakes the test disk, as Testable::upload() does

    $hashes = (new \Livewire\Features\SupportFileUploads\FileUploadController)
        ->validateAndStore([$file], \Livewire\Features\SupportFileUploads\FileUploadConfiguration::disk());

    $test->call('_finishUpload', '_editor.images', $hashes, true, $append);
}

// Documents the server contract of the toolbar's append = false; the toolbar itself is guarded in TiptapTest.
it('echoes one fresh preview url for each of two uploads on one mounted component (#296)', function () {
    \Illuminate\Support\Facades\Storage::fake('local');
    config()->set('livewire.temporary_file_upload.disk', 'local');

    $test = Livewire::test(ComponentHelpersFixture::class);

    uploadEditorImage($test, 'a.jpg', append: false);
    $first = $test->get('_editor.images');

    uploadEditorImage($test, 'b.jpg', append: false);
    $second = $test->get('_editor.images');

    $test->assertOk();
    expect($first)->toHaveCount(1)->and($second)->toHaveCount(1);
    expect($second[0])->toBeString()->toContain('preview-file')->not->toBe($first[0]);
});

it('does not call temporaryUrl() on a url left in _editor.images by an earlier upload, even when the upload appends (#296)', function () {
    \Illuminate\Support\Facades\Storage::fake('local');
    config()->set('livewire.temporary_file_upload.disk', 'local');

    $test = Livewire::test(ComponentHelpersFixture::class);

    uploadEditorImage($test, 'a.jpg', append: false);
    // an older client, or a host's own uploadMultiple(), still appends to the url string the hook left
    uploadEditorImage($test, 'b.jpg', append: true);

    $images = $test->assertOk()->get('_editor.images');

    expect($images)->toHaveCount(1);
    expect($images[0])->toBeString()->toContain('preview-file');
});


/**
 * The missing-trait check follows Livewire's render stack: the component whose view is
 * rendering. mount(), an action and a static page have none, so rendering table markup
 * to a string there (an export, a PDF, a mail body) is not an error.
 */
it('does not throw for table markup rendered in mount() or an action of a component without WithTable', function () {
    $test = Livewire::test(TraitGuardActionFixture::class);

    expect($test->get('html'))->toContain('data-atom-table');

    $test->set('html', '')->call('export');

    expect($test->get('html'))->toContain('data-atom-table');
});

it('checks the child that is rendering, not its parent', function () {
    // a parent with WithTable cannot cover a child without it
    expect(fn () => Livewire::test(TraitGuardParentFixture::class, ['child' => TraitGuardChildFixture::class]))
        ->toThrow(Exception::class, 'to '.TraitGuardChildFixture::class);

    // and the child's own trait is enough, whatever the parent uses
    Livewire::test(TraitGuardParentFixture::class, ['child' => TraitGuardTableChildFixture::class])
        ->assertSeeHtml('data-atom-table');
});

it('checks a lazy component when it renders, not when its placeholder does', function () {
    foreach ([TraitGuardChildFixture::class => false, TraitGuardTableChildFixture::class => true] as $class => $hasTrait) {
        // the placeholder has no table and needs no trait
        $test = Livewire::test($class, ['lazy' => true])->assertDontSeeHtml('data-atom-table');

        preg_match('/__lazyLoad\(&#039;([^&]+)&#039;\)/', $test->html(), $match);

        expect($match)->not->toBeEmpty('the lazy placeholder must carry its load call');

        if ($hasTrait) {
            $test->call('__lazyLoad', $match[1])->assertSeeHtml('data-atom-table');
        }
        else {
            expect(fn () => $test->call('__lazyLoad', $match[1]))->toThrow(Exception::class, 'WithTable');
        }
    }
});

it('checks an update render of the same component', function () {
    $test = Livewire::test(TraitGuardTableChildFixture::class)->call('$refresh')->assertSeeHtml('data-atom-table');

    expect($test->effects['html'] ?? $test->html())->toContain('data-atom-table');
});

/**
 * Livewire calls a trait's hook for a property of the same name too, with the value
 * where the path would be; an array value was a TypeError (500).
 */
it('survives a host property named like a trait', function (string $property) {
    $test = Livewire::test(HookNamedPropertiesFixture::class)
        ->set($property, ['a'])
        ->assertOk()
        ->assertSet($property, ['a']);

    $test->set($property, [])->assertOk();
})->with(['withTable', 'withEditor', 'withBreadcrumbs', 'withUrlFilters']);

it('still refuses a raw: sort when the property named like the trait is set in the same request', function () {
    Livewire::test(HookNamedPropertiesFixture::class)
        ->set('_table.sort.column', 'raw:(SELECT 1)')
        ->assertForbidden();
});

/**
 * A component with a breadcrumbs() method and no WithBreadcrumbs throws at mount, except
 * where the method is plainly not WithBreadcrumbs' convention.
 */
it('ignores a #[Computed] property that happens to be called breadcrumbs', function () {
    $component = new class extends Component {
        #[\Livewire\Attributes\Computed]
        public function breadcrumbs($breadcrumbs = null) { return ['Home']; }

        public function render() { return '<div>{{ count($this->breadcrumbs) }}</div>'; }
    };

    Livewire::test($component::class)->assertOk()->assertSee('1');
});

it('ignores a component that lives in vendor/', function () {
    $dir = base_path('vendor/atom-test-package');
    @mkdir($dir, 0777, true);
    file_put_contents($dir.'/VendorBreadcrumbsComponent.php', '<?php
        namespace AtomTestPackage;
        class VendorBreadcrumbsComponent extends \Livewire\Component {
            public function breadcrumbs($b) { return []; }
            public function render() { return "<div>vendor</div>"; }
        }');

    try {
        require_once $dir.'/VendorBreadcrumbsComponent.php';

        Livewire::test(\AtomTestPackage\VendorBreadcrumbsComponent::class)->assertOk()->assertSee('vendor');
    }
    finally {
        @unlink($dir.'/VendorBreadcrumbsComponent.php');
        @rmdir($dir);
    }
});

it('ignores a breadcrumbs() inherited from a vendor/ class', function () {
    $dir = base_path('vendor/atom-test-package');
    @mkdir($dir, 0777, true);
    file_put_contents($dir.'/VendorBase.php', '<?php
        namespace AtomTestPackage;
        abstract class VendorBase extends \Livewire\Component {
            public function breadcrumbs($b) { return []; }
        }');

    try {
        require_once $dir.'/VendorBase.php';

        $component = new class extends \AtomTestPackage\VendorBase {
            public function render() { return '<div>inherited</div>'; }
        };

        Livewire::test($component::class)->assertOk()->assertSee('inherited');
    }
    finally {
        @unlink($dir.'/VendorBase.php');
        @rmdir($dir);
    }
});

it('still throws for a host component with its own plain breadcrumbs() method', function () {
    $component = new class extends Component {
        public function breadcrumbs($breadcrumbs) { return $breadcrumbs; }

        public function render() { return '<div></div>'; }
    };

    expect(fn () => Livewire::test($component::class))->toThrow(Exception::class, 'WithBreadcrumbs');
});

it('leaves a breadcrumbs() that takes no parameter alone: v3 passed the builder in', function () {
    $component = new class extends Component {
        public function breadcrumbs() { return []; }

        public function render() { return '<div>zero</div>'; }
    };

    Livewire::test($component::class)->assertOk()->assertSee('zero');
});

it('ignores a package installed through a symlink (a Composer path repository) and a custom vendor-dir', function () {
    $real = sys_get_temp_dir().'/atom-pkg-'.bin2hex(random_bytes(4));
    $link = sys_get_temp_dir().'/atom-pkg-link-'.bin2hex(random_bytes(4));
    mkdir($real.'/src', 0777, true);
    file_put_contents($real.'/src/LinkedPackageComponent.php', '<?php
        namespace AtomLinkedPackage;
        class LinkedPackageComponent extends \\Livewire\\Component {
            public function breadcrumbs($b) { return []; }
            public function render() { return "<div>linked</div>"; }
        }');
    symlink($real, $link);

    $original = \Composer\InstalledVersions::getAllRawData()[0];

    try {
        require_once $real.'/src/LinkedPackageComponent.php';

        // the package is installed at a symlink that points outside any vendor/
        $data = $original;
        $data['versions']['acme/linked'] = ['pretty_version' => '1.0.0', 'version' => '1.0.0.0', 'reference' => null, 'type' => 'library', 'install_path' => $link, 'aliases' => [], 'dev_requirement' => false];
        \Composer\InstalledVersions::reload($data);

        Livewire::test(\AtomLinkedPackage\LinkedPackageComponent::class)->assertOk()->assertSee('linked');

        // and without the registration the same component is a host's own and throws
        \Composer\InstalledVersions::reload($original);

        expect(fn () => Livewire::test(\AtomLinkedPackage\LinkedPackageComponent::class))->toThrow(Exception::class, 'WithBreadcrumbs');
    }
    finally {
        \Composer\InstalledVersions::reload($original);
        @unlink($link);
        @unlink($real.'/src/LinkedPackageComponent.php');
        @rmdir($real.'/src');
        @rmdir($real);
    }
});

/**
 * Livewire before 4.4.8 pops its render stack without a `finally`: a view that throws
 * leaves a stale component on it. On a long-lived worker every later table rendered
 * outside a render (a mail, a PDF) must not be taken for a missing trait. No flush
 * between the two. Livewire 4.4.8 pops in a `finally`, so the entry is planted by hand
 * when the throwing view no longer leaves one, and the test does not depend on which
 * Livewire version is installed.
 */
it('is not fooled by a render stack left behind by a view that threw', function () {
    try {
        app('livewire')->mount(RenderThrowsFixture::class);
    }
    catch (Throwable) {
    }

    try {
        if (empty(HandleComponents::$renderStack)) {
            HandleComponents::$renderStack[] = new RenderThrowsFixture;
        }

        // the stale entry is really there, and no component is current
        expect(HandleComponents::$renderStack)->not->toBeEmpty();
        expect(app('livewire')->current())->toBeFalsy();

        expect(Blade::render('<atom:table><x-slot:checked>Act</x-slot:checked><x-slot:rows></x-slot:rows></atom:table>'))->toContain('data-atom-table');
    }
    finally {
        HandleComponents::$renderStack = [];
    }
});

it('checks a table inside an island, which never pushes the render stack', function () {
    // the exception message is asserted on the response body, which hides it unless debug is on
    config(['app.debug' => true]);

    $test = Livewire::test(IslandTableFixture::class);

    $test->assertDontSeeHtml('data-atom-table');

    $name = $test->snapshot['memo']['islands'][0]['name'];

    // the island loads through an update request that names it in the call's metadata
    $response = $this->withHeaders(['X-Livewire' => 'true'])->postJson(app('livewire')->getUpdateUri(), [
        'components' => [[
            'snapshot' => json_encode($test->snapshot),
            'updates' => [],
            'calls' => [['method' => '__lazyLoadIsland', 'params' => [], 'metadata' => ['island' => ['name' => $name, 'mode' => 'morph']]]],
        ]],
    ]);

    expect($response->status())->toBe(500);
    expect($response->getContent())->toContain('needs the WithTable trait');
});

it('does nothing when Livewire no longer exposes the render stack', function () {
    // the guard is a property_exists() on the class; this pins that it names the property it reads
    expect(property_exists(HandleComponents::class, 'renderStack'))->toBeTrue();
});

/**
 * The browser can set _editor.images to anything. Only an upload has a temporary url.
 */
it('ignores a non-upload value the browser sets on _editor.images', function () {
    $test = Livewire::test(ComponentHelpersFixture::class)->set('_editor.images', ['x', 42, ['a']])->assertOk();

    expect($test->get('_editor.images'))->toBe([]);

    Livewire::test(ComponentHelpersFixture::class)->set('_editor.images', 'x')->assertOk();
});

/**
 * Livewire reads the URL into a property before mount(), through no update event, so the
 * raw: sort gate never sees it: a WithTable component must not take `_table` from the URL.
 */
trait WithUrlTableFoo
{
    protected $queryStringWithUrlTableFoo = ['_table.sort'];
}

dataset('table query string forms', [
    'queryString property' => fn () => new class extends Component {
        use WithTable;
        protected $queryString = ['_table'];
        public function render() { return '<div></div>'; }
    },
    'a path under _table' => fn () => new class extends Component {
        use WithTable;
        protected $queryString = ['_table.sort'];
        public function render() { return '<div></div>'; }
    },
    'keyed with an alias' => fn () => new class extends Component {
        use WithTable;
        protected $queryString = ['_table.sort.column' => ['as' => 'sort']];
        public function render() { return '<div></div>'; }
    },
    'queryString method' => fn () => new class extends Component {
        use WithTable;
        protected function queryString() { return ['search', '_table']; }
        public function render() { return '<div></div>'; }
    },
    'queryString member of another trait' => fn () => new class extends Component {
        use WithTable, WithUrlTableFoo;
        public function render() { return '<div></div>'; }
    },
    '#[Url] on a redeclared _table' => fn () => new class extends Component {
        use WithTable;
        #[\Livewire\Attributes\Url]
        public $_table = [
            'sort' => ['column' => null, 'direction' => null],
            'checkboxes' => [],
            'select_all' => false,
            'max_rows' => 100,
            'show_trashed' => false,
            'show_selected' => false,
        ];
        public function render() { return '<div></div>'; }
    },
]);

it('refuses a WithTable component that takes _table from the URL', function ($component) {
    expect(fn () => Livewire::test($component::class))->toThrow(Exception::class, 'puts `_table` in its query string');
})->with('table query string forms');

it('leaves a WithTable component with an ordinary query string, and a component without WithTable, alone', function () {
    $ordinary = new class extends Component {
        use WithTable;
        public string $search = '';
        protected $queryString = ['search', 'page'];
        public function render() { return '<div>ok</div>'; }
    };

    $without = new class extends Component {
        protected $queryString = ['_table'];
        public $_table = [];
        public function render() { return '<div>ok</div>'; }
    };

    Livewire::test($ordinary::class)->assertOk();
    Livewire::test($without::class)->assertOk();
});

it('refuses a browser call to either job progress helper, and no path or entry comes back', function (string $name) {
    config(['cache.default' => 'array', 'app.debug' => true]);
    JobProgress::scopeUsing(fn () => 'org-1');
    Auth::setUser(new GenericUser(['id' => 7]));
    JobProgressStore::write(JobProgressStore::key('export:invoice'), JobProgressStore::entry('r', 'finished', ['file' => '/srv/data/secret-7.xlsx']));

    $test = Livewire::test(JobProgressFixture::class);

    expect(fn () => $test->call($name, 'export:invoice'))->toThrow(MethodNotFoundException::class);

    // a crafted update request, not the test helper: refused by Livewire's own allow-list before the helper could run
    $response = $this->withHeaders(['X-Livewire' => 'true'])->postJson(app('livewire')->getUpdateUri(), [
        'components' => [[
            'snapshot' => json_encode($test->snapshot),
            'updates' => [],
            'calls' => [['method' => $name, 'params' => ['export:invoice'], 'metadata' => []]],
        ]],
    ]);

    expect($response->status())->toBeGreaterThanOrEqual(400)
        ->and($response->getContent())->toContain("Public method [{$name}] not found")
        ->and($response->getContent())->not->toContain('secret-7')
        ->and(JobProgress::for('export:invoice')->exists())->toBeTrue();   // forgetJobProgress did not run
})->with(['jobProgress', 'forgetJobProgress']);
