<div class="space-y-4">
    <atom:tiptap wire:model="body" toolbar="basic" :readonly="$locked" />
    <atom:tiptap wire:model="extra" toolbar="none" />

    <div>
        <atom:button wire:click="save" data-save>Save</atom:button>
        <atom:button wire:click="saveAndClear" data-save-clear>Save and clear</atom:button>
        <atom:button wire:click="replace" data-replace>Replace</atom:button>
        <atom:button wire:click="revert" data-revert>Revert</atom:button>
        <atom:button wire:click="replaceLocked" data-replace-locked>Replace locked</atom:button>
        <atom:button wire:click="saveAndLock" data-save-lock>Save and lock</atom:button>
        Saves: <span data-saves>{{ $saves }}</span>
    </div>

    <pre data-saved>{{ $saved }}</pre>
    <pre data-saved-extra>{{ $savedExtra }}</pre>
</div>
