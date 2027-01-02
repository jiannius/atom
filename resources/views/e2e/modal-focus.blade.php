@php
// Where the focus lands when a modal opens (#337): each modal is opened from its own button, by keyboard, so a second Enter
// hits whatever took the focus. `window.ran` counts the actions that ran.
$modals = ['actions', 'link', 'row', 'field', 'autofocus', 'text', 'combobox', 'searchable', 'filter', 'slide'];
@endphp

<atom:html title="E2E: modal focus" :vite="[]">
<div class="p-4" x-data>
    @foreach ($modals as $name)
        <button type="button" id="open-{{ $name }}" x-on:click="$dispatch('atom-modal-show', { name: '{{ $name }}', variant: '{{ $name === 'slide' ? 'slide' : '' }}' })">Open {{ $name }}</button>
    @endforeach

    <button type="button" id="open-alert" x-on:click="atom.alert({ message: 'Saved' }).then(() => window.ran = (window.ran || 0) + 1)">Open alert</button>
    <button type="button" id="open-confirm" x-on:click="atom.confirm({ message: 'Sure?' }).then(() => window.ran = (window.ran || 0) + 1, () => {})">Open confirm</button>
</div>

<atom:modal name="actions">
    <p>Last send failed.</p>
    <atom:button x-on:click="window.ran = (window.ran || 0) + 1">Send again</atom:button>
</atom:modal>

<atom:modal name="link">
    <p>Read the <a id="first-link" href="#terms" x-on:click="window.ran = (window.ran || 0) + 1">terms</a>.</p>
    <input id="after-link" aria-label="Name">
</atom:modal>

{{-- a row with an href is a link: Enter on it opens the page --}}
<atom:modal name="row">
    <table>
        <tbody>
            <atom:table.row href="#first-row"><td>Invoice</td></atom:table.row>
        </tbody>
    </table>
</atom:modal>

<atom:modal name="field">
    <input id="first-field" aria-label="Subject">
    <button type="button">Send</button>
</atom:modal>

<atom:modal name="autofocus">
    <button type="button">Cancel</button>
    <button type="button" id="wanted" autofocus>Send</button>
</atom:modal>

{{-- nothing but the close button --}}
<atom:modal name="text">
    <p>Nothing to do here.</p>
</atom:modal>

{{-- a custom select is a form field, although what takes the focus is a button --}}
<atom:modal name="combobox">
    <atom:select variant="listbox" label="Status" :options="['Draft', 'Sent']"/>
</atom:modal>

{{-- with a search box the trigger has no role="combobox", and is a form field all the same --}}
<atom:modal name="searchable">
    <atom:select variant="listbox" searchable label="Status" :options="['Draft', 'Sent']"/>
</atom:modal>

<atom:modal name="filter">
    <atom:select variant="filter" searchable label="Status" :options="['Draft', 'Sent']"/>
</atom:modal>

<atom:modal name="slide">
    <atom:button x-on:click="window.ran = (window.ran || 0) + 1">Delete</atom:button>
</atom:modal>

<atom:alert/>
<atom:confirm/>

@livewireScripts
</atom:html>
