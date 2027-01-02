<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One edit made to a change of a balance after it was made (see the
// balance_change_edits migration).
class BalanceChangeEdit extends Model
{
    protected $fillable = ['account_id', 'kind', 'entry_id', 'user_id', 'field', 'from', 'to'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Kept: who's signed in made it, on the account shown.
    public static function record(string $kind, int $entryId, string $field, $from, $to): void
    {
        $from = $from === null || $from === '' ? null : (string) $from;
        $to = $to === null || $to === '' ? null : (string) $to;
        if ($from === $to) {
            return;
        }
        static::create([
            'account_id' => activeAccountId(),
            'kind' => $kind,
            'entry_id' => $entryId,
            'user_id' => auth()->id(),
            'field' => $field,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
