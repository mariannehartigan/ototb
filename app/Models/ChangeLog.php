<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One change a user made, for the Change Log tab (see App\Support\ChangeRecorder).
class ChangeLog extends Model
{
    protected $fillable = ['account_id', 'user_id', 'section', 'item', 'action', 'changes', 'undo_action_id'];

    // The save it came from (for its Undo button).
    public function undoAction(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(UndoAction::class);
    }

    protected $casts = [
        'changes' => 'array',
    ];

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }
}
