@props([
    'href' => null,
    'icon' => null,
    'iconSuffix' => null,
    'variant' => null,
    'rel' => 'noopener noreferrer nofollow',
    'newtab' => false,
])

{{-- `variant` is declared only to keep it off the anchor: the link has one look (the accent ink), so `variant="accent"` changes nothing. --}}
@php
// a link that was given an href which safe_url() refused goes nowhere, so it
// must not look or act like one (a link with no href at all may carry wire:click)
$blocked = filled($href) && safe_url($href) === null;
$href = safe_url($href);

$classes = Arr::toCssClasses([
    'text-accent-ink underline underline-offset-[3px] decoration-1 decoration-current/40 hover:decoration-current',
    'cursor-pointer' => !$blocked,
    $icon || $iconSuffix ? 'inline-flex items-center gap-2' : '',
]);

/* the slot's HTML is escaped already, and `merge()` escapes the label again: read it back as the text a reader sees (#341) */
$merges = [
    'href' => $href,
    'rel' => $blocked ? null : $rel,
    'target' => $newtab && !$blocked ? '_blank' : null,
    'aria-label' => html_entity_decode(strip_tags($slot->toHtml()), ENT_QUOTES | ENT_HTML5),
];
@endphp

{{-- No whitespace inside the anchor: it would be underlined, and a link in a sentence would run on past its last letter. For the same reason nothing follows the closing tag: a newline there is a space before the full stop in "Use <atom:link>Settings</atom:link>." (#179). --}}
<a {{ $attributes->class($classes)->merge($merges) }}>@if ($icon)<x-dynamic-component :component="'atom::icon.'.$icon" class="size-4 shrink-0"/>@endif{{ $slot->isEmpty() ? $href : $slot }}@if ($iconSuffix)<x-dynamic-component :component="'atom::icon.'.$iconSuffix" class="size-4 shrink-0"/>@endif</a>@php /* the file's last newline stays out of the output */ @endphp
