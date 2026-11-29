{{-- Issue #293: the modal's X must be clickable when the modal holds an <atom:form> (a `relative` box that paints
     over an X with no z-index). Pointer hit-testing needs real stacking, and the stacking is Tailwind utilities
     (`absolute`, `z-10`), which the rig does not have, so this page opts in to the consumer build
     (tests/consumer/build.mjs): /atom/e2e/modal-form-close?tw=floor|latest. --}}
@php
$tw = in_array(request()->query('tw'), ['floor', 'latest'], true) ? request()->query('tw') : 'floor';
@endphp

<atom:html title="E2E: Modal form close" :vite="[]" :dark="false" :styles="['/atom/e2e/consumer-css/'.$tw]">
<div style="padding: 24px">
    <button type="button" data-open="inset" x-data x-on:click="atom.modal('inset-form').show()">Open inset</button>
    <button type="button" data-open="padded" x-data x-on:click="atom.modal('padded-form').show()">Open padded</button>
    <button type="button" data-open="slide" x-data x-on:click="atom.modal('slide-form').slide('right')">Open slide</button>
</div>

<atom:modal name="inset-form" inset>
    <atom:form inset>
        <div class="p-6">
            <h2>Inset form</h2>
            <input type="text" aria-label="Name">
        </div>
    </atom:form>
</atom:modal>

<atom:modal name="padded-form">
    <atom:form>
        <h2>Padded form</h2>
        <input type="text" aria-label="Name">
    </atom:form>
</atom:modal>

<atom:modal name="slide-form" inset>
    <atom:form inset>
        <div class="p-6">
            <h2>Slide form</h2>
            <input type="text" aria-label="Name">
        </div>
    </atom:form>
</atom:modal>

@livewireScripts
</atom:html>
