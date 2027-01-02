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
                // (Exactly when it was made: the Plan tab's Recent changes.)
                'at' => $entry->created_at?->toIso8601String(),
                'amount' => $amount,
                'change' => $previous === null ? null : round($amount - $previous, 2),
                'note' => $entry->note,
                'source' => $entry->source ?: null,
                // From reconciling an expense (its date moves the rest of it too).
                'receipt' => (bool) $entry->receipt_id,
                'receipt_id' => $entry->receipt_id,
                // Who made it; nobody on record: "Automatic" for what the app
                // does by itself (a weekly budget applied, a month's surplus
                // or shortage), otherwise "Unknown" (e.g. made before who
                // made it was kept).
                'user' => $entry->by_name ?? $entry->user?->name
                    ?? ($entry->source === 'Weekly budget applied' || $entry->is_month_surplus ? 'Automatic' : 'Unknown'),
                // (The name of the login it was made with, for Today's
                // changes, whatever was typed in By.)
                'login' => $entry->user?->name,
            ];
            $previous = $amount;
        }

        return array_reverse($rows);
    }

    // Whether the column at the right has anything to show for it: a change
    // that wasn't 0, or a start that wasn't at 0 (as BalanceHistory.vue
    // leaves out the rest there). None: its arrow isn't shown.
    public static function hasChanges(Collection $entries): bool
    {
        return self::rowsHaveChanges(self::of($entries));
    }

    // The same, for rows already made with of().
    public static function rowsHaveChanges(array $rows): bool
    {
        foreach ($rows as $row) {
            if ($row['change'] !== null ? $row['change'] != 0 : $row['amount'] != 0) {
                return true;
            }
        }

        return false;
    }

    // How many of a balance's latest rows go with the page (the Plan tab's
    // Budget and Credit lines), so its changes show straight away when
    // opened, while the rest are fetched.
    public const PREVIEW = 10;

    // A line's changes made in the last 25 hours, for the Plan tab's Recent
    // changes column (the page keeps each until the end of the day it was
    // made, or an hour if made in the last hour before midnight, by the
    // computer's own clock): what it was, the amount before and after.
    // (A change of nothing isn't one.)
    public static function recent(array $rows, string $section, string $line, string $key): array
    {
        $since = now()->subHours(25);
        $recent = [];
        foreach ($rows as $row) {
            if (! $row['at'] || \Carbon\Carbon::parse($row['at'])->lt($since)) {
                continue;
            }
            if ($row['change'] !== null && $row['change'] == 0) {
                continue;
            }
            $recent[] = [
                'key' => $key . ':' . $row['id'],
                'section' => $section,
                'line' => $line,
                'what' => $row['source'] ?: ($row['change'] === null ? 'Added' : 'Changed'),
                // (What was typed with it, when it's not already the what.)
                'note' => $row['source'] && $row['note'] !== $row['source'] ? $row['note'] : ($row['source'] ? null : $row['note']),
                'change' => $row['change'],
                'amount' => $row['amount'],
                'previous' => $row['change'] === null ? null : round($row['amount'] - $row['change'], 2),
                'user' => $row['login'] ?? $row['user'],
                'at' => $row['at'],
            ];
        }

        return $recent;
    }

    private static function day($entry): string
    {
        $date = $entry->date ?? $entry->created_at;
        return $date ? \Carbon\Carbon::parse($date)->toDateString() : '';
    }
}
