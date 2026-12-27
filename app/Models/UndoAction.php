<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// One change a person made, that Undo can put back (see UndoRecorder).
class UndoAction extends Model
{
    protected $fillable = ['account_id', 'user_id', 'label', 'undoable', 'undone_at', 'change_logs'];

    protected $casts = [
        'undoable' => 'boolean',
        'undone_at' => 'datetime',
        'change_logs' => 'array',
    ];

    public function rows(): HasMany
    {
        return $this->hasMany(UndoRow::class);
    }

    // The person's latest change on the account not undone yet (the one Undo
    // puts back next), from the last day.
    public static function latestFor(int $userId, int $accountId): ?self
    {
        return static::where('user_id', $userId)
            ->where('account_id', $accountId)
            ->whereNull('undone_at')
            ->where('created_at', '>=', now()->subDay())
            ->orderByDesc('id')
            ->first();
    }
}
