@props([
    'placeholder' => 'Search',
])

@php
// The search box normally has no visible label, so the placeholder is its name. A caller
// can still pass one, and then it names the field — an aria-label would win over the
// <label> and the announced name would stop matching the visible one (WCAG 2.5.3).
$merges = ['placeholder' => $placeholder];

// Width and margin classes on the tag (`sm:w-96`, `max-w-sm`, `ms-auto`) size and place the search box, so they sit on its root; every
// other class (a background, a border, a font) still styles the input, as it always did (see Attributes::splitLayoutClasses()).
[$rootClass, $inputClass] = \Jiannius\Atom\Services\Attributes::splitLayoutClasses($attributes->get('class'));

if ($inputClass !== '') {
    $merges['class'] = $inputClass;
}

if (!filled($attributes->get('label'))) {
    $merges['aria-label'] = t($placeholder);
}

// A bound search is a filter like the selects beside it, so it reports to
// the table filter bar the same way: a chip named by the placeholder, and a
// do-clear listener so "Clear all" (or the chip's own x) empties the box too.
// The key is the one the select and date filters use. A search with no binding
// keeps the plain enter-to-refresh behaviour.
$filterKey = \Jiannius\Atom\Services\TableFilterChip::key($attributes);

// The chip is named by the placeholder, and the bar appends its own ':', so a
// trailing "..." or ellipsis would read "Search customers...:".
$chipLabel = preg_replace('/[\s.\x{2026}]+$/u', '', t($placeholder)) ?: t($placeholder);

// The bound model, when there is one, is what the chip follows when something other
// than the box changes it (a host reset, a .live round trip).
$wireModel = $attributes->wire('model')->value();

// A deferred model still updates the client's state on every keystroke, so the watch
// fires while the user types; the chip would show, and push the table down, before any
// search ran. It waits for Enter or blur unless the model is .live (rows filter as the
// user types, so the chip should follow them). `.live.enter` is not that: it sends on Enter.
$followsTyping = $wireModel && $attributes->wire('model')->hasModifier('live') && ! $attributes->wire('model')->hasModifier('enter');

// A `$parent.` model is not this component's to set: `$wire.$set` would write a `$parent` property on the child, a 500.
$syncs = $wireModel && ! str_starts_with($wireModel, '$parent');

$refresh = ($syncs ? 'sync(); ' : '')."\$dispatch('table-filter:changed'); \$wire.\$refresh()";

// A bound box applies only an Enter that was pressed in it: the filter bar puts the focus back here while the Enter that
// pressed a chip's x is still down, and its keyup would refresh a second time.
$onEnter = $filterKey ? "if (pressed) { pressed = false; emit(); $refresh }" : $refresh;
@endphp

<div
{{ (new \Illuminate\View\ComponentAttributeBag(['class' => $rootClass]))->class('relative') }}
@if ($filterKey)
x-data="{
    unwatch: null,
    {{-- what was last reported to the bar, and whether the user has typed since (set in the capture phase: the watch below
         runs straight after wire:model's own input listener, before a bubbling one) --}}
    applied: '',
    typed: false,
    pressed: false,
@if ($wireModel)
    {{-- report only: no refresh and no 'changed', so it cannot loop back into a request.
         A method, not x-init: x-init runs its last expression, and $watch returns the
         function that stops it, so ending x-init on it would unwatch at once.
         A deferred model is ignored while the user is typing: Enter and leaving the box report it. --}}
    init () {
        this.unwatch = this.$wire.$watch(@js($wireModel), value => {
            if (!@js($followsTyping) && this.typed) {
                return
            }

            this.report(value)
        })
    },
    destroy () {
        this.unwatch?.()
    },
@endif
    box () {
        return this.$el.closest('[data-atom-table-search]').querySelector('input')
    },
@if ($syncs)
    {{-- hand the model what the box holds before a refresh: `.blur`, `.change` and `.enter` models get it late, and never
         get a clear. Compared trimmed, so a `.trim` model keeps its own value. --}}
    sync () {
        const value = this.box().value

        if (String(this.$wire.$get(@js($wireModel)) ?? '').trim() !== value.trim()) this.$wire.$set(@js($wireModel), value, false)
    },
@endif
    report (value) {
        value = String(value ?? '').trim()
        this.applied = value
        this.typed = false

        atom.tableFilter.set(this.$dispatch, @js($filterKey), @js($chipLabel), { operator: ':', display: value === '' ? null : value })
    },
    emit () {
        // $el is whichever element is calling (the input on Enter, the wrapper otherwise)
        this.report(this.box().value)
    },
    {{-- Reports what the box holds and answers whether that differs from what was last applied. Focus going to one of the
         input's own buttons, or the whole window losing focus, has not left the box. --}}
    leaving (event) {
        if (this.$root.contains(event.relatedTarget) || this.$root.contains(document.activeElement)) return false

        const changed = this.box().value.trim() !== this.applied

        this.emit()

        return changed
    },
}"
x-init="$nextTick(() => emit())"
x-on:input.capture="typed = true"
x-on:keydown.enter.capture="pressed = true"
{{-- the input's own buttons (the clear one) must not take the focus on a press: Safari gives a clicked button none, so the
     box would look left, and the text being cleared would be applied --}}
x-on:mousedown="if ($event.target.closest('button')) $event.preventDefault()"
{{-- leaving applies what was typed, as Enter does. A `.live` model has reported it while it was typed, so nothing is left. --}}
x-on:focusout="if (leaving($event)) { {!! $refresh !!} }"
x-on:table-filter:do-clear.window="
    if (atom.tableFilter.cleared($event, @js($filterKey))) {
        const input = $el.querySelector('input')

        if (input.hasAttribute('data-atom-disabled')) return

        input.value = ''
        input.dispatchEvent(new Event('input', { bubbles: true }))
        emit()
        {!! $refresh !!}
    }
"
@endif
@if ($filterKey) data-atom-filter-key="{{ $filterKey }}" @endif
data-atom-table-search>
    {{-- The spinner is the input's own `loading` slot, so it is pinned to the input box (not the label/caption/error
         block around it) and replaces the clear button while it shows. Scoped to the search's own $refresh so it only
         spins on search, not on pagination/sort. Rows stay visible (no skeleton swap). --}}
    <atom:input
        icon="search"
        {{ $attributes->except('class')->merge($merges) }}
        x-on:keyup.enter.prevent="{!! $onEnter !!}">
        <x-slot:loading wire:loading.flex wire:target="$refresh">
            <atom:icon.loading class="size-4" />
        </x-slot:loading>
    </atom:input>
</div>
