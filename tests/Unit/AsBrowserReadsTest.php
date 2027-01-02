<?php

// asBrowserReads() stands between the recorded renders and today's, so what it must NOT call equal matters as much as what it must.

it('reads a class or style value the same whether or not it was escaped', function (string $raw, string $escaped) {
    expect(asBrowserReads($escaped))->toBe(asBrowserReads($raw));
})->with([
    'child selector' => ['<div class="[&>*]:hidden">', '<div class="[&amp;&gt;*]:hidden">'],
    'less than' => ['<div class="[@media(width<40rem)]:hidden">', '<div class="[@media(width&lt;40rem)]:hidden">'],
    'apostrophe' => ['<div class="before:content-[\'x\']">', '<div class="before:content-[&#039;x&#039;]">'],
    'style' => ['<div style="content: \'a&b\'">', '<div style="content: &#039;a&amp;b&#039;">'],
]);

it('still tells apart what a browser reads differently', function (string $one, string $other) {
    expect(asBrowserReads($one))->not->toBe(asBrowserReads($other));
})->with([
    'a class escaped twice' => ['<div class="[&>*]:hidden">', '<div class="[&amp;amp;&amp;gt;*]:hidden">'],
    'another class' => ['<div class="[&>*]:hidden">', '<div class="[&amp;&gt;*]:block">'],
    'a quote that closes the value' => ['<div class="a" data-x="b">', '<div class="a&quot; data-x=&quot;b">'],
    'another attribute' => ['<div title="a&b">', '<div title="a&amp;b">'],
    'a bound class' => ['<div x-bind:class="a && b">', '<div x-bind:class="a &amp;&amp; b">'],
    'text' => ['<div>a&b</div>', '<div>a&amp;b</div>'],
]);
