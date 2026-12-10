@php
// The table's checked bar on the consumer's Tailwind: ?tw=floor|latest, ?dark=1, ?accent=%23rrggbb, and the fixture's own
// ?frameless=1, ?tone=accent, ?sticky=1, ?buttons=3 (how many bulk actions), ?delete=1 (a delete bulk action), ?pin=1
// (sticky-checked-bar), ?rows=60. ?shell=sidebar|header draws it inside that shell, under its sticky bar. With ?rows a spacer follows
// the table, so the page scrolls past its end.
$tw = in_array(request()->query('tw'), ['floor', 'latest'], true) ? request()->query('tw') : 'latest';
$accent = preg_match('/^#[0-9a-f]{6}$/i', (string) request()->query('accent')) ? request()->query('accent') : null;
$shell = in_array(request()->query('shell'), ['sidebar', 'header'], true) ? request()->query('shell') : null;
$after = request()->query('rows') ? 1500 : 0;
$styles = ['/atom/e2e/consumer-css/'.$tw];
@endphp

@if ($shell)
<x-dynamic-component :component="'atom::layouts.'.$shell" title="E2E: Table Checked" :vite="[]" :styles="$styles">
    <x-slot:actions>
        <atom:button size="sm">New</atom:button>
    </x-slot>

    <div class="p-6">
        <livewire:atom-e2e-table-checked />
        <div style="height: {{ $after }}px"></div>
    </div>

    @livewireScripts
</x-dynamic-component>
@else

<atom:html title="E2E: Table Checked" :vite="[]" :dark="request()->query('dark') === '1'" :styles="$styles">
@if ($accent)
<style>:root { --color-accent: {{ $accent }}; }</style>
@endif

<div class="p-6">
    <livewire:atom-e2e-table-checked />
    <div style="height: {{ $after }}px"></div>
</div>

<atom:confirm/>

@livewireScripts
</atom:html>
@endif
