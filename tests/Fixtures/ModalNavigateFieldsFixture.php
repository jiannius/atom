<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Fields that talk to the server when they lose the focus, held inside a modal that is open when the page is swapped
 * (issue #314), and a form whose errors raise atom's error toast from inside that modal.
 */
class ModalNavigateFieldsFixture extends Component
{
    #[Url]
    public string $draft = '';

    public string $note = '';

    public string $required = '';

    /**
     * Always fails while the field is empty.
     */
    public function save(): void
    {
        $this->validate(['required' => 'required'], ['required.required' => 'Required is required.']);
    }

    /**
     * Render the fixture view.
     */
    public function render()
    {
        return view('atom-test::modal-navigate-fields');
    }
}
