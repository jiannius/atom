@php
// <atom:modal> with a field, opened on load: ?slide=1 (a slide-over), ?dismissible=0 (a modal the backdrop does not close), ?tw=floor|latest.
// A text-selection drag from the field that ends on the backdrop must not close it (#303).
$tw = in_array(request()->query('tw'), ['floor', 'latest'], true) ? request()->query('tw') : 'latest';
$dismissible = request()->query('dismissible') !== '0';
@endphp

<atom:html title="E2E: modal backdrop drag" :vite="[]" :styles="['/atom/e2e/consumer-css/'.$tw]">
<div class="p-4">
    <atom:modal name="backdrop-drag" :dismissible="$dismissible" data-testid="dialog">
        <div class="p-6">
            <atom:input label="Subject"/>
        </div>
    </atom:modal>
</div>

<div x-data x-init="$nextTick(() => atom.modal('backdrop-drag').{{ request()->query('slide') === '1' ? 'slide' : 'show' }}())"></div>

@livewireScripts
</atom:html>
