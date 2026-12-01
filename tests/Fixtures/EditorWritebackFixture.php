<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Jiannius\Atom\Traits\WithEditor;
use Livewire\Component;

/**
 * An editor whose save converts the document through the cast and writes the converted value back to the
 * property, as a host does to swap the temporary image URLs for the stored ones. `replace()` is a change
 * the server makes on its own (a form reset, another record loaded).
 */
class EditorWritebackFixture extends Component
{
    use WithEditor;

    public ?string $body = null;

    public ?string $saved = null;

    /** A second editor on the same component, saved and written back with the first. */
    public ?string $extra = null;

    public ?string $savedExtra = null;

    public int $saves = 0;

    /** Renders the first editor read-only, as a host does while it is busy. */
    public bool $locked = false;

    /**
     * Store the document the way a model would, then hand the stored value back to the editor.
     */
    public function save(): void
    {
        $model = new EditorWritebackModel;
        $model->body = $this->body;

        $this->saved = $model->body;
        $this->body = $model->body;

        $second = new EditorWritebackModel;
        $second->body = $this->extra;

        $this->savedExtra = $second->body;
        $this->extra = $second->body;
        $this->saves++;
    }

    /**
     * Load a different document, which the browser did not send.
     */
    public function replace(): void
    {
        $this->body = json_encode([
            'type' => 'doc',
            'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Loaded by the server']]]],
        ]);
    }

    /**
     * Save, then empty the form, as a host does after it creates a record.
     */
    public function saveAndClear(): void
    {
        $this->save();

        $this->body = null;
        $this->extra = null;
    }

    /**
     * Lock the first editor and load a different document into it in the same request.
     */
    public function replaceLocked(): void
    {
        $this->locked = true;
        $this->replace();
    }

    /**
     * Save, then lock the first editor in the same response: no more edits.
     */
    public function saveAndLock(): void
    {
        $this->save();

        $this->locked = true;
    }

    /**
     * Put back what the last save stored (a Cancel), which the editor held earlier.
     */
    public function revert(): void
    {
        $this->body = $this->saved;
    }

    /**
     * Render the fixture view.
     */
    public function render()
    {
        return view('atom-test::editor-writeback');
    }
}
