{{-- A palette whose items hold an apostrophe and an ampersand, which its filter reads from `data-label` (#341). --}}
<atom:html title="E2E: command labels" :vite="[]">
<atom:command name="labels">
    <atom:command.item>{{ "Tom's garage" }}</atom:command.item>
    <atom:command.item>{{ 'Smith & co' }}</atom:command.item>
    <atom:command.item>Invoices</atom:command.item>
</atom:command>

@livewireScripts
</atom:html>
