<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Jiannius\Atom\Casts\AsTiptapContent;

/**
 * Never saved: it only runs a value through AsTiptapContent::set() and reads it back, the way a host's
 * model does when it stores the editor's document. Its image store is a fixed URL, so the e2e needs no disk.
 */
class EditorWritebackModel extends Model
{
    protected $casts = ['body' => AsTiptapContent::class];

    /**
     * Where every uploaded image "is stored".
     */
    public function tiptapStoreImage(string $tmpPath, string $key): string
    {
        return '/atom/e2e/editor-writeback/stored.png';
    }
}
