@props([
    'more' => null,   // slot: overflow filter controls
    'overflow' => null,   // 'card' => expandable card row; 'modal' => form-shaped modal; null/default => popover
    'chips' => 'below',
])

@php
$attributes = $attributes->except(\Jiannius\Atom\Services\FormMarker::KEY);
@endphp

{{-- `chips="inline"` puts each active filter ahead of the controls, in the one wrapping row (after a `<atom:table.search>` that sits in the slot: the search keeps the first place),, as a sentence pill ("Issued is
     1 Apr 2026 to 30 Apr 2026", with a name, a muted operator and the value) that its x removes. A control can name its own
     operator in the event's `operator` detail (default `is`; the search says `:`, which reads "Search: foo").
     Pair it with `add` on a select filter or a date range, which draws the control as a dashed "+ Customer" pill. Once a value
     is set the pill is the chip: the control draws it itself (a button that opens its own menu, and an x beside it), and says so
     in the event's `self` detail, so this bar skips its own copy of that chip, keeping it only for Clear all, the More filters
     count and the controls that do not draw one (the search, a filter without `add`, anything in the "More filters" slot).
     A control marks itself `data-atom-filter-active` while its chip is up, which orders it ahead of the bare pills like the
     bar's own chips. The "More filters" slot is marked `data-atom-table-filters-more`; the count on that button is the
     number of chips whose control sits in it. --}}
@php
$inline = $chips === 'inline';

// The overflow modal is opened by name like any other, so it needs one that
// can't collide with a host app's own bare <atom:modal> — that one defaults to
// the enclosing Livewire component's name, so this suffixes it. current()
// returns false (not null) when no component is on the stack.
$modalName = ((app('livewire')->current() ?: null)?->getName() ?: 'atom').'-table-filters';

/* The More filters button is a pill like the add pills (26px, text-xs), on the surface with a hairline: it is not an add, so
   it is not dashed. The count is the number of active filters whose control sits in the slot, and is gone at zero. */
$moreButton = 'inline-flex h-[26px] shrink-0 items-center gap-1.5 appearance-none rounded-pill border border-control-border bg-surface px-2.5 text-xs text-fg hover:bg-surface-sunken';

ob_start();
@endphp
<atom:icon.sliders-horizontal class="size-3.5 text-fg-muted" />
<span>{{ t('More filters') }}</span>
<span x-show="moreCount" x-cloak x-text="moreCount" class="inline-flex h-4 min-w-4 items-center justify-center rounded-pill bg-fg px-1 text-[10px] font-medium leading-none tabular-nums text-canvas" data-atom-table-filters-more-count></span>
@php
$moreButtonContent = new \Illuminate\Support\HtmlString(ob_get_clean());
@endphp

<div
x-data="{
    chips: {},
    expanded: false,
    {{-- A chip's control is disabled when it, or the element holding it, carries `data-atom-disabled` (its own `disabled`, or a disabled form's; the search
         prints it on its input). The marker is the DOM's, which a binding cannot watch, so `stamp` counts the marker's changes for the bindings below to
         depend on. What hides a chip's x is backed by the guards in clear() and clearAll(), and by the controls' own do-clear handlers. --}}
    stamp: 0,
    observer: null,
    {{-- The bar itself, kept from init. `$root` is looked up from whatever element is calling, and a chip's x is gone from the
         page by the time the focus is put back, so read from it then `$root` is undefined. --}}
    bar: null,
    init() {
        this.bar = this.$root
        this.observer = new MutationObserver(() => this.stamp++)
        this.observer.observe(this.scope(), { subtree: true, attributes: true, attributeFilter: ['data-atom-disabled'] })
    },
    destroy() { this.observer?.disconnect() },
    off(chip) {
        this.stamp

        return !!chip?.source?.isConnected && !!(chip.source.closest?.('[data-atom-disabled]') ?? chip.source.querySelector?.('[data-atom-disabled]'))
    },
    get clearable() { return this.active.some(chip => !this.off(chip)) },
    set(event) {
        const { key, label, display, operator, self } = event.detail
        const empty = display === null || display === '' || (Array.isArray(display) && display.length === 0)
        if (empty) { delete this.chips[key] } else { this.chips[key] = { label, display, operator: operator ?? @js(t('is')), self: !!self, source: event.target, more: !!event.target?.closest?.('[data-atom-table-filters-more]') && this.$root.contains(event.target) } }
    },
    get active() { return Object.entries(this.chips).map(([key, v]) => ({ key, ...v })) },
    get shown() { return this.active.filter(chip => !chip.self) },
    get moreCount() { return this.active.filter(chip => chip.more).length },
    {{-- A chip's x, or Clear all, takes the thing the focus was on out of the page: the focus goes back where the user can keep
         working, after the controls have cleared and the chip is gone (a frame later). Where it goes: the cleared control's own
         button (the add pill it turns back into, or its trigger), if that control is in this bar and showing; else the next chip;
         else the search. A control marks its root `data-atom-filter-key`. A closed "More filters" menu is laid out (its `flex`
         class beats the browser's display:none), so what is inside a closed popover counts as out of sight. --}}
    visible(el) { return !!el && el.getClientRects().length > 0 && el.checkVisibility?.() !== false && !el.closest('[popover]:not(:popover-open)') },
    scope() { return this.bar.closest('[data-atom-table-toolbar]') ?? this.bar },
    controls() { return [...this.scope().querySelectorAll('[data-atom-filter-key]:not([data-atom-table-search])')] },
    reach(control) {
        const el = control?.querySelector('[data-atom-filter-chip-body], [data-atom-select-combobox], input, button')

        return this.visible(el) ? el : null
    },
    search() { return this.scope().querySelector('[data-atom-table-search] input') },
    refocus(find) { requestAnimationFrame(() => this.$nextTick(() => find()?.focus())) },
    clear(key) {
        if (this.off(this.chips[key])) return

        this.$dispatch('table-filter:do-clear', { key })
        this.refocus(() => this.reach([...this.scope().querySelectorAll('[data-atom-filter-key]')].find(el => el.dataset.atomFilterKey === key))
            ?? [...this.bar.querySelectorAll('[data-atom-table-filter-chip]')].filter(chip => chip.dataset.chipKey !== key).map(chip => chip.querySelector('button')).find(el => this.visible(el))
            ?? this.search())
    },
    clearAll() {
        this.active.filter(chip => !this.off(chip)).forEach(chip => this.$dispatch('table-filter:do-clear', { key: chip.key }))
        this.refocus(() => this.controls().map(el => this.reach(el)).find(Boolean) ?? this.search())
    },
}"
x-on:table-filter:set.window="set($event)"
{{ $attributes->class($inline ? 'flex min-h-control min-w-0 grow flex-wrap items-center gap-2 [&>.contents>*]:order-2 [&>.contents>[data-atom-table-search]]:order-0 [&>.contents>[data-atom-filter-active]]:order-1' : 'grow space-y-3') }}
data-atom-table-filters
data-chips="{{ $inline ? 'inline' : 'below' }}">
    {{-- the overflow button is a filter control like the rest, so it sits in the
         same wrapping row, straight after the last one. A grow wrapper around the
         slot used to push it to the far end of the bar, where it read as a table
         action sitting with Export rather than as the last filter. --}}
    @if ($inline)
        <template x-for="chip in shown" x-bind:key="chip.key" hidden>
            <div class="order-1 inline-flex h-[26px] items-center gap-1.5 rounded-pill bg-neutral-bg ps-2.5 pe-1.5 text-xs text-fg" x-bind:data-chip-key="chip.key" data-atom-table-filter-chip>
                <span class="font-medium" x-text="chip.label"></span>
                <span class="text-fg-muted" x-text="chip.operator" x-bind:class="chip.operator === ':' && '-ms-1.5'"></span>
                <span x-text="chip.display"></span>
                <button type="button" x-show="!off(chip)" x-on:click="clear(chip.key)" x-bind:aria-label="@js(t('Remove filter')) + ': ' + chip.label" class="flex size-4 items-center justify-center rounded-pill text-fg-muted transition-colors hover:text-fg">
                    <atom:icon.close class="size-3.5" />
                </button>
            </div>
        </template>
    @endif

    <div @class(['flex flex-wrap items-center gap-3' => ! $inline, 'contents' => $inline])>
        {{ $slot }}

        @isset($more)
            @if ($overflow === 'card')
                <button type="button" class="{{ $moreButton }}" x-on:click="expanded = !expanded" x-bind:aria-expanded="expanded ? 'true' : 'false'" data-atom-table-filters-more-button>
                    {{ $moreButtonContent }}
                </button>
            @elseif ($overflow === 'modal')
                {{-- the trigger is display:contents too, so the button is the flex item two levels down: the container's order rule never reaches it, so it carries the same order-2 itself (harmless in the below layout, where it is last anyway) --}}
                <atom:modal.trigger :name="$modalName">
                    <button type="button" class="{{ $moreButton }} order-2" data-atom-table-filters-more-button>
                        {{ $moreButtonContent }}
                    </button>
                </atom:modal.trigger>
            @else
                <atom:dropdown class="shrink-0" locked>
                    <button type="button" class="{{ $moreButton }}" data-atom-table-filters-more-button>
                        {{ $moreButtonContent }}
                    </button>
                    <atom:menu popover class="p-3 min-w-sm flex flex-wrap items-center gap-3" data-atom-table-filters-more>
                        {{ $more }}
                    </atom:menu>
                </atom:dropdown>
            @endif
        @endisset
    </div>

    @if (isset($more) && $overflow === 'card')
        <div x-show="expanded" x-cloak @class(['p-4 rounded-panel border bg-surface flex flex-wrap items-center gap-3', 'w-full' => $inline]) data-atom-table-filters-more>
            {{ $more }}
        </div>
    @endif

    @if (isset($more) && $overflow === 'modal')
        {{-- a modal has room a filter bar doesn't, so the slot is laid out as a form
             here — one field per row. The fields themselves (label + control) are the
             caller's to write: a control that isn't a filter variant still filters,
             it just registers no chip. --}}
        <atom:modal :name="$modalName" class="max-w-xl" aria-label="{{ t('More filters') }}">
            <atom:heading size="lg">{{ t('More filters') }}</atom:heading>

            <atom:form.grid cols="1" class="mt-6" data-atom-table-filters-more>
                {{ $more }}
            </atom:form.grid>
        </atom:modal>
    @endif

    @if ($inline)
        <atom:button variant="ghost" size="sm" class="order-3" x-show="clearable" x-cloak x-on:click="clearAll()">{{ t('Clear all') }}</atom:button>
    @else
        <div x-show="active.length" x-cloak class="flex flex-wrap items-center gap-2">
            <template x-for="chip in active" x-bind:key="chip.key" hidden>
                <div class="inline-flex h-[26px] items-center gap-1.5 rounded-pill bg-neutral-bg px-2.5 text-xs text-fg" data-atom-table-filter-chip>
                    <span class="text-fg-muted" x-text="chip.label + ':'"></span>
                    <span x-text="chip.display"></span>
                    <button type="button" x-show="!off(chip)" x-on:click="clear(chip.key)" x-bind:aria-label="@js(t('Remove filter')) + ': ' + chip.label" class="text-fg-muted transition-colors hover:text-fg">
                        <atom:icon.close class="size-3.5" />
                    </button>
                </div>
            </template>

            <atom:button variant="ghost" size="sm" x-show="clearable" x-on:click="clearAll()">{{ t('Clear all') }}</atom:button>
        </div>
    @endif
</div>
