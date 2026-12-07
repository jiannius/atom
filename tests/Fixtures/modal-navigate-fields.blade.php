<div>
    {{-- `window.__fired` is the spec's record of every host handler that ran --}}
    <input type="text" data-change x-data wire:change="$set('draft', $event.target.value)" x-on:change="window.__fired.push('change')" x-on:blur="window.__fired.push('blur of the change field')">
    <input type="text" data-blur x-data wire:model.live.blur="note" x-on:blur="window.__fired.push('blur')">

    <atom:form wire:submit="save">
        <atom:input label="Required" wire:model="required" />
        <atom:button type="submit" data-save>Save</atom:button>
    </atom:form>
</div>
