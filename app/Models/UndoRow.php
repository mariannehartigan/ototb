<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A row an UndoAction added, changed or removed: as it was before and after.
class UndoRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['undo_action_id', 'table', 'row_id', 'op', 'before', 'after'];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
    ];
}
