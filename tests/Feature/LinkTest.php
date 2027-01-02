<?php

use Illuminate\Support\Facades\Blade;

describe('link', function () {
    it('renders an anchor in the accent ink with a solid underline', function () {
        $html = Blade::render('<atom:link href="/docs">Read the docs</atom:link>');

        expect($html)
            ->toContain('<a')
            ->toContain('href="/docs"')
            ->toContain('Read the docs')
            ->toContain('underline')
            ->toContain('text-accent-ink')
            ->not->toContain('decoration-dotted');
    });

    it('renders a leading icon', function () {
        $html = Blade::render('<atom:link href="/x" icon="link">Linked</atom:link>');

        expect($html)
            ->toContain('data-atom-icon')
            ->toContain('inline-flex items-center gap-2');
    });

    it('falls back to the href as text when no slot is given', function () {
        $html = Blade::render('<atom:link href="https://example.com" />');

        expect($html)->toContain('https://example.com');
    });

    it('opens in a new tab when newtab is set', function () {
        $html = Blade::render('<atom:link href="/x" newtab>Go</atom:link>');

        expect($html)->toContain('target="_blank"');
    });
});

// #341: the label is read from the slot's HTML, which is escaped already; escaping it again made a screen reader read "Tom&#039;s"
describe('the link\'s aria-label', function () {
    it('is the text a reader sees, escaped once', function (string $blade, string $label) {
        $anchor = domQuery(Blade::render($blade, ['name' => "Tom's & co"]), '//a')[0];

        expect($anchor->getAttribute('aria-label'))->toBe($label);
    })->with([
        'an echoed name' => ['<atom:link href="/x">{{ $name }}</atom:link>', "Tom's & co"],
        'a name typed in the template' => ['<atom:link href="/x">Tom\'s <b>shop</b></atom:link>', "Tom's shop"],
        'an entity typed in the template' => ['<atom:link href="/x">Tom &amp; Jerry</atom:link>', 'Tom & Jerry'],
    ]);

    it('lets nothing out of the attribute', function () {
        $name = '"><script>alert(1)</script> <b onclick=x>';
        $html = Blade::render('<atom:link href="/x">{{ $name }}</atom:link>', compact('name'));

        expect(domQuery($html, '//script|//b'))->toBeEmpty()
            ->and(domQuery($html, '//a')[0]->getAttribute('aria-label'))->toBe($name);
    });
});
