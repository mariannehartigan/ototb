<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

// Balance entries the app made during a save, not typed in (e.g. ticking a
// pay received moves its budget lines into their balances): at the end of
// the save each gets what the save did as its reason, e.g. "Ticked Pay
// received" (the same words as the Undo pop-up). See RecordUndo.
class BalanceSources
{
    private static array $entries = [];

    public static function remember(Model $entry): void
    {
        self::$entries[] = $entry;
    }

    // (Saved through the model so Undo puts it back with the rest; not in
    // the change log.)
    public static function fill(string $reason): void
    {
        $entries = self::$entries;
        self::$entries = [];
        if ($reason === '') {
            return;
        }
        ChangeRecorder::paused(function () use ($entries, $reason) {
            foreach ($entries as $entry) {
                if ($entry->exists && $entry->source === null) {
                    $entry->forceFill(['source' => mb_strimwidth($reason, 0, 255, '…')])->save();
                }
            }
        });
    }

    public static function forget(): void
    {
        self::$entries = [];
    }
}
