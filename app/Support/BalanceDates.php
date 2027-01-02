<?php

namespace App\Support;

use App\Models\AccountBalance;
use App\Models\BudgetBalance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

// Moves one change of a balance (a budget's, or a bank or credit account's)
// to another day. Each entry holds the balance as it stood then, so the
// change itself is kept (e.g. −20.00) and the balances it sits between are
// worked out again in the new order: the balance as it is now stays the same.
class BalanceDates
{
    public static function move(Model $entry, string $date): void
    {
        $date = Carbon::parse($date)->toDateString();
        if (self::day($entry) === $date) {
            return;
        }

        $entries = self::sameBalance($entry)->get()->sortBy(fn ($each) => self::sortKey($each))->values();

        // How much each one changed it (the first: where it started).
        $changes = [];
        $previous = 0.0;
        foreach ($entries as $each) {
            $changes[$each->id] = round((float) $each->amount - $previous, 2);
            $previous = (float) $each->amount;
        }

        // The date itself is what the person changed (in the Change Log)...
        $moved = $entries->firstWhere('id', $entry->id);
        $moved->date = $date;
        $moved->save();

        // ...and the balances in between follow (worked out, not listed).
        ChangeRecorder::paused(function () use ($entries, $changes) {
            $running = 0.0;
            foreach ($entries->sortBy(fn ($each) => self::sortKey($each)) as $each) {
                $running = round($running + $changes[$each->id], 2);
                if (round((float) $each->amount, 2) !== $running) {
                    $each->amount = $running;
                    $each->save();
                }
            }
        });

        $entry->refresh();
    }

    // One change made a different amount (e.g. −20.00 made −25.00): the
    // balances after it follow, so the balance as it is now changes by the
    // difference. (The change itself is what the person changed, in the
    // Change Log; the balances after it are worked out, not listed.)
    public static function rechange(Model $entry, float $change): void
    {
        $entries = self::sameBalance($entry)->get()->sortBy(fn ($each) => self::sortKey($each))->values();

        $changes = [];
        $previous = 0.0;
        foreach ($entries as $each) {
            $changes[$each->id] = round((float) $each->amount - $previous, 2);
            $previous = (float) $each->amount;
        }
        $changes[$entry->id] = round($change, 2);

        $running = 0.0;
        $amounts = [];
        foreach ($entries as $each) {
            $running = round($running + $changes[$each->id], 2);
            $amounts[$each->id] = $running;
        }

        $edited = $entries->firstWhere('id', $entry->id);
        $edited->amount = $amounts[$edited->id];
        $edited->save();

        ChangeRecorder::paused(function () use ($entries, $amounts, $entry) {
            foreach ($entries as $each) {
                if ($each->id === $entry->id) {
                    continue;
                }
                if (round((float) $each->amount, 2) !== $amounts[$each->id]) {
                    $each->amount = $amounts[$each->id];
                    $each->save();
                }
            }
        });

        $entry->refresh();
    }

    // Takes one change off its balance (an expense being changed): the
    // balances after it follow, so the balance as it is now goes back by
    // what it changed. (The first, where it started: the rest stay.)
    public static function remove(Model $entry): void
    {
        $entries = self::sameBalance($entry)->get()->sortBy(fn ($each) => self::sortKey($each))->values();

        $changes = [];
        $previous = 0.0;
        foreach ($entries as $each) {
            $changes[$each->id] = round((float) $each->amount - $previous, 2);
            $previous = (float) $each->amount;
        }

        $entries->firstWhere('id', $entry->id)?->delete();

        ChangeRecorder::paused(function () use ($entries, $changes, $entry) {
            $running = 0.0;
            foreach ($entries as $each) {
                if ($each->id === $entry->id) {
                    continue;
                }
                $running = round($running + $changes[$each->id], 2);
                if (round((float) $each->amount, 2) !== $running) {
                    $each->amount = $running;
                    $each->save();
                }
            }
        });
    }

    // The entries of the same balance (all of one budget's, or one account's).
    private static function sameBalance(Model $entry)
    {
        return $entry instanceof BudgetBalance
            ? BudgetBalance::sameBalance($entry)
            : AccountBalance::where('debit_credit_account_id', $entry->debit_credit_account_id);
    }

    // Oldest first: by day, then in the order they were made, the way the
    // latest balance is found (one with no date counts as the oldest).
    private static function sortKey(Model $entry): string
    {
        return sprintf('%s|%012d', self::day($entry), $entry->id);
    }

    private static function day(Model $entry): string
    {
        return $entry->date ? Carbon::parse($entry->date)->toDateString() : '0000-00-00';
    }
}
