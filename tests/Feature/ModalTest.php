<?php

use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    view()->share('errors', new ViewErrorBag);
});

/**
 * Build a stand-in for a Livewire component on the stack — modal name
 * defaults only need getName().
 */
function fakeLivewireComponent(string $name = 'fixture-component'): object
{
    return new class ($name) {
        public function __construct(public string $name) {}

        public function getName(): string
        {
            return $this->name;
        }
    };
}

describe('modal', function () {
    it('renders a dialog wired to the modal alpine component', function () {
        $html = renderBlade('<atom:modal name="test-modal">Body</atom:modal>');

        expect($html)
            ->toContain('<dialog')
            ->toContain('x-data="modal({')
            ->toContain("name: 'test-modal'")
            ->toContain('x-on:atom-modal-show.window="showModal"')
            ->toContain('x-on:atom-modal-close.window="closeModal"')
            ->toContain('x-on:keydown.escape.stop="escapeClose"')
            ->toContain('wire:ignore.self')
            ->toContain('Body')
            ->not->toContain('scope:'); // targeting is by name only
    });

    it('defaults the name to the current Livewire component name', function () {
        $html = withLivewireContext(
            fakeLivewireComponent('my-page'),
            fn () => renderBlade('<atom:modal>Body</atom:modal>'),
        );

        expect($html)->toContain("name: 'my-page'");
    });

    it('renders without a name outside a Livewire context', function () {
        // Regression: app('livewire')->current() returns false outside a
        // component render — getName() on it was a fatal error.
        $html = renderBlade('<atom:modal>Body</atom:modal>');

        expect($html)->toContain('name: null');
    });

    it('is dismissible and escapable by default', function () {
        $html = renderBlade('<atom:modal name="m">Body</atom:modal>');

        expect($html)
            ->toContain('escapable: true')
            ->toContain('x-on:click="backdropClick"')
            ->toContain('x-on:pointerdown="backdropPress"');
    });

    it('drops backdrop dismissal when dismissible is false', function () {
        $html = renderBlade('<atom:modal name="m" :dismissible="false">Body</atom:modal>');

        expect($html)
            ->not->toContain('backdropClick')
            ->not->toContain('backdropPress')
            // the other two switches are independent
            ->toContain('escapable: true')
            ->toContain('aria-label="Close"');
    });

    it('keeps ESC from closing when escapable is false', function () {
        $html = renderBlade('<atom:modal name="m" :escapable="false">Body</atom:modal>');

        expect($html)
            ->toContain('escapable: false')
            // the keydown stays bound (modal.js prevents it) for the focus inside the
            // dialog; the JS side gates the close
            ->toContain('x-on:keydown.escape.stop="escapeClose"')
            // the other two switches are independent
            ->toContain('x-on:click="backdropClick"')
            ->toContain('aria-label="Close"');
    });

    it('sets closedby="none" only when escapable is false (#174)', function () {
        // the dialog's own guard against Escape pressed with the focus outside it; WebKit has no closedby, so the cancel listener is the other
        expect(renderBlade('<atom:modal name="m" :escapable="false">Body</atom:modal>'))
            ->toContain('closedby="none"')
            ->toContain('x-on:cancel.self="cancelModal"')
            ->toContain('x-on:close.self="syncClosed"');

        expect(renderBlade('<atom:modal name="m">Body</atom:modal>'))
            ->not->toContain('closedby')
            ->toContain('x-on:cancel.self="cancelModal"')
            ->toContain('x-on:close.self="syncClosed"');
    });

    it('renders a labelled close button by default', function () {
        $html = renderBlade('<atom:modal name="m">Body</atom:modal>');

        expect($html)
            ->toContain('aria-label="Close"')
            ->toContain('x-on:click="closeModal"');
    });

    it('omits the close button when closeable is false', function () {
        $html = renderBlade('<atom:modal name="m" :closeable="false">Body</atom:modal>');

        expect($html)->not->toContain('aria-label="Close"');
    });

    it('caps width at the viewport with a zero-specificity default', function () {
        // Regression: the class was written as [:where(&):max-w-full], which
        // Tailwind silently drops — no max-width ever shipped in the CSS.
        $html = renderBlade('<atom:modal name="m">Body</atom:modal>');

        expect($html)->toContain(')]:max-w-full');
    });

    it('merges consumer classes onto the dialog', function () {
        $html = renderBlade('<atom:modal name="m" class="max-w-2xl">Body</atom:modal>');

        expect($html)
            ->toContain('max-w-2xl')
            ->toContain('group/modal');
    });

    // A dialog is content-sized, so a max-w-* capped a width nothing set: the
    // modal rendered at the min-w-sm floor (336px) however large the cap, with
    // no error to notice. Worst inside <atom:form.grid cols="auto">, a
    // container query that then never reached two columns.
    // `w-full` as its own class, not the tail of the max-w-full default — a
    // plain toContain('w-full') passes on the unfixed component.
    $standaloneWFull = '/(?<![-\w:])w-full/';

    it('gives a max-w-* modal a width to cap', function (string $class) use ($standaloneWFull) {
        $html = renderBlade('<atom:modal name="m" class="'.$class.'">Body</atom:modal>');

        expect($html)->toMatch($standaloneWFull);
    })->with(['max-w-2xl', 'max-w-screen-lg', 'max-w-[900px]']);

    it('leaves a content-sized modal alone when no max-w is given', function () use ($standaloneWFull) {
        $html = renderBlade('<atom:modal name="m" class="rounded-none">Body</atom:modal>');

        // the zero-specificity default is still there; the sizing opt-in is not
        expect($html)->toContain(')]:max-w-full')->not->toMatch($standaloneWFull);
    });

    it('does not add w-full when the caller gives the width itself beside a max-w-*', function (string $class) use ($standaloneWFull) {
        $html = renderBlade('<atom:modal name="m" class="'.$class.'">Body</atom:modal>');

        // only a phone is held to the viewport (the caller's max-w-* replaced the max-w-full default)
        expect($html)->not->toMatch($standaloneWFull)->toContain('max-sm:w-full');
    })->with(['w-[28rem] max-w-lg', 'max-w-lg w-96', 'md:w-96 max-w-lg', '!w-96 max-w-lg']);

    it('still adds w-full when the max-w-* stands alone or the other width is not the dialog\'s', function (string $class) use ($standaloneWFull) {
        expect(renderBlade('<atom:modal name="m" class="'.$class.'">Body</atom:modal>'))->toMatch($standaloneWFull);
    })->with(['max-w-lg', 'max-w-lg min-w-0', 'max-w-lg [&_img]:w-4', 'max-w-lg *:w-4']);

    it('sizes the form modal, whose width comes from cols', function () use ($standaloneWFull) {
        // form.modal sets max-w-2xl itself, so it needs the same treatment
        expect(renderBlade('<atom:form.modal name="m">F</atom:form.modal>'))->toMatch($standaloneWFull);
    });

    it('removes padding when inset', function () {
        expect(renderBlade('<atom:modal name="m" inset>Body</atom:modal>'))->toContain('p-0');
        expect(renderBlade('<atom:modal name="m">Body</atom:modal>'))->toContain('p-6');
    });
});

describe('modal.trigger', function () {
    it('shows the modal by name on click', function () {
        $html = renderBlade('<atom:modal.trigger name="m"><button>Open</button></atom:modal.trigger>');

        expect($html)
            ->toContain('data-atom-modal-trigger')
            ->toContain("atom.modal('m').show()")
            ->toContain('<button>Open</button>');

        /* the guard is escaped in the attribute (`&#039;`), which the browser reads back as the same value */
        expect(html_entity_decode($html, ENT_QUOTES))->toContain('$el.querySelector(\'button[disabled]\')');
    });

    it('slides the modal when the slide prop is set', function () {
        $html = renderBlade('<atom:modal.trigger name="m" slide="left"><button>Open</button></atom:modal.trigger>');

        expect($html)->toContain("atom.modal('m').slide('left')");
    });

    it('binds a document-level keyboard shortcut', function () {
        $html = renderBlade('<atom:modal.trigger name="m" shortcut="meta.k"><button>Open</button></atom:modal.trigger>');

        expect($html)
            ->toContain('x-on:keydown.meta.k.document')
            ->toContain("atom.modal('m').show()");
    });

    it('uses the slide variant for the shortcut too', function () {
        $html = renderBlade('<atom:modal.trigger name="m" slide="bottom" shortcut="meta.k"><button>Open</button></atom:modal.trigger>');

        expect($html)->toContain("x-on:keydown.meta.k.document=\"\$event.preventDefault(); atom.modal('m').slide('bottom')\"");
    });

    it('defaults the name to the current Livewire component name', function () {
        // Mirrors the modal's own default so a bare trigger pairs with a
        // bare modal in the same component.
        $html = withLivewireContext(
            fakeLivewireComponent('my-page'),
            fn () => renderBlade('<atom:modal.trigger><button>Open</button></atom:modal.trigger>'),
        );

        expect($html)->toContain("atom.modal('my-page').show()");
    });
});

describe('form.modal', function () {
    it('renders a form inside a modal with a submit button', function () {
        $html = renderBlade('<atom:form.modal name="m"><div>Fields</div></atom:form.modal>');

        expect($html)
            ->toContain('<dialog')
            ->toContain('<form')
            ->toContain('type="submit"')
            ->toContain('Save')
            ->toContain('Fields');
    });

    it('maps cols to a max width', function () {
        expect(renderBlade('<atom:form.modal name="m">F</atom:form.modal>'))->toContain('max-w-2xl');
        expect(renderBlade('<atom:form.modal name="m" cols="3">F</atom:form.modal>'))->toContain('max-w-4xl');
        expect(renderBlade('<atom:form.modal name="m" cols="1">F</atom:form.modal>'))->toContain('max-w-xl');
    });

    /** The classes of the rendered dialog, as a list */
    function formModalClasses(string $class): array
    {
        preg_match('/<dialog[^>]*\sclass="([^"]*)"/s', renderBlade('<atom:form.modal name="m" cols="1" class="'.$class.'">F</atom:form.modal>'), $m);

        return preg_split('/\s+/', html_entity_decode($m[1] ?? ''));
    }

    it('lets a width class from the caller replace the one cols derives', function (string $class, bool $capped) {
        $classes = formModalClasses($class);

        expect($classes)->toContain($class)->not->toContain('max-w-xl');
        // a fixed width stands alone; a max-w-* still gets the w-full it caps, as on <atom:modal>
        $capped ? expect($classes)->toContain('w-full') : expect($classes)->not->toContain('w-full');
    })->with([
        'arbitrary width' => ['w-[28rem]', false],
        'theme width' => ['w-md', false],
        'smaller max width' => ['max-w-md', true],
        'breakpoint max width' => ['sm:max-w-lg', true],
    ]);

    it('keeps the cols width when the caller sets none', function (string $class) {
        expect(formModalClasses($class))->toContain('max-w-xl')->toContain('w-full');
    })->with([
        'no width' => ['rounded-none'],
        'a min width' => ['min-w-0'],
        'a width for a child' => ['[&_svg]:w-4'],
        'a width for a child under a variant' => ['sm:[&>img]:w-8'],
        'a star variant' => ['*:w-4'],
    ]);

    it('treats a width that only applies under a variant as the width at every size, so the base one is given too', function () {
        expect(formModalClasses('md:w-96'))->not->toContain('max-w-xl')->toContain('md:w-96');
        expect(formModalClasses('w-full md:w-96'))->not->toContain('max-w-xl')->toContain('w-full', 'md:w-96');
    });

    it('keeps the cols width when the caller gives no class at all', function () {
        expect(renderBlade('<atom:form.modal name="m" cols="3">F</atom:form.modal>'))->toContain('max-w-4xl');
    });

    it('renders the delete slot next to the submit button', function () {
        $html = renderBlade(<<<'HTML'
            <atom:form.modal name="m">
                <div>Fields</div>
                <x-slot:delete><button type="button">Remove</button></x-slot:delete>
            </atom:form.modal>
        HTML);

        expect($html)->toContain('Remove');
    });

    it('forwards the close switches to the modal', function () {
        $html = renderBlade('<atom:form.modal name="m" :dismissible="false" :escapable="false" :closeable="false">F</atom:form.modal>');

        expect($html)
            ->toContain('escapable: false')
            ->not->toContain('backdropClick')
            ->not->toContain('backdropPress')
            ->not->toContain('aria-label="Close"');
    });
});
