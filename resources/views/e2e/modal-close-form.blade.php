@php
// <atom:modal> holding an <atom:form>, opened on load: ?inset=1 (no padding: the form covers the close button), ?slide=1 (a slide-over), ?tw=floor|latest.
// The form is `relative`, so the close button's wrapper must stay after the slot (or get stacking of its own), or the form paints over it (#293).
$tw = in_array(request()->query('tw'), ['floor', 'latest'], true) ? request()->query('tw') : 'latest';
$inset = request()->query('inset') === '1';
@endphp

<atom:html title="E2E: modal close button over a form" :vite="[]" :styles="['/atom/e2e/consumer-css/'.$tw]">
<div class="p-4">
    <atom:modal name="close-form" :inset="$inset" data-testid="dialog">
        <atom:form x-on:submit.prevent>
            <div class="p-6">
                <atom:input label="Subject"/>
            </div>
        </atom:form>
    </atom:modal>
</div>

<div x-data x-init="$nextTick(() => atom.modal('close-form').{{ request()->query('slide') === '1' ? 'slide' : 'show' }}())"></div>

@livewireScripts
</atom:html>
