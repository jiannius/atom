<?php

/**
 * Livewire leaves a bare identifier in a `wire:` expression alone when it is a key of an enclosing Alpine scope, so a key of the
 * modal's x-data shadows a same-named method of the host's component (issue #307: `cancel`, `cleanUp`, `closedNatively`).
 * The list below is the modal's scope as it stands; adding a key is a choice, so name it so a host will not have it.
 */
it('keeps the keys of the modal scope to the known list', function () {
    $source = file_get_contents(__DIR__.'/../../resources/js/alpinejs/modal.js');

    // keys of the returned object sit at 8 spaces: `key: value`, `key (...) {`, `key() {`, `async key (`, `get key (`
    preg_match_all('/^ {8}(?:async\s+|get\s+|set\s+)?(\w+)\s*(?:\(|:)/m', $source, $matches);

    // a floor, so a change of indentation or style cannot make the list below pass by matching nothing
    expect(count($matches[1]))->toBeGreaterThanOrEqual(9);

    expect($matches[1])->toEqualCanonicalizing([
        'name',
        'escapable',
        'showModal',
        'closeModal',
        'resetModal',
        'escapeClose',
        'cancelModal',
        'syncClosed',
        'backdropClick',
    ]);
});
