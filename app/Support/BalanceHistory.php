<?php

namespace App\Support;

use Illuminate\Support\Collection;

// A balance's entries as the Plan tab's history shows them, newest first:
// the amount, how much it changed from the one before, when, who, and the
// explanation typed (or, made by the app, why).
class BalanceHistory
{
    public static function of(Collection $entries): array
    {
        $oldestFirst = $entries
            // (As the balance itself goes: one with no date, a starting
            // balance, is the oldest; it still shows the day it was made.)
            ->sortBy(fn ($entry) => sprintf('%s|%012d', $entry->date ? self::day($entry) : '0000-00-00', $entry->id))
            ->values();

        $rows = [];
        $previous = null;
        foreach ($oldestFirst as $entry) {
            $amount = round((float) $entry->amount, 2);
            $rows[] = [
                'id' => $entry->id,
                'date' => self::day($entry),
                'time' => $entry->created_at?->timezone(config('app.timezone'))->format('g:i a'),
                'amount' => $amount,
                'change' => $previous === null ? null : round($amount - $previous, 2),
                'note' => $entry->note,
                'source' => $entry->source ?: null,
                // From reconciling an expense (its date moves the rest of it too).
                'receipt' => (bool) $entry->receipt_id,
                'receipt_id' => $entry->receipt_id,
                'user' => $entry->user?->name,
            ];
            $previous = $amount;
        }

        return array_reverse($rows);
    }

    private static function day($entry): string
    {
        $date = $entry->date ?? $entry->created_at;
        return $date ? \Carbon\Carbon::parse($date)->toDateString() : '';
    }
}
