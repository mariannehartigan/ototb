<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Expense;
use App\Models\Income;
use App\Support\ChangeRecorder;

// Expenses added on the Plan tab ("Add an expense"): which income each comes
// from.
class AddedExpenseService
{
    // "Whatever works best": of the incomes not received yet that come in on
    // or before the due date, the one with the most left over for its size
    // after this expense (e.g. $600 left of $2,000 beats $400 left of
    // $1,000). None: "Bills still to come out".
    public function bestIncome(string $date, float $amount): ?Income
    {
        $best = $this->openIncomes($date)
            ->sortByDesc(fn ($income) => [
                round(((float) $income->amount - (float) $income->expenses_sum_amount - $amount) / (float) $income->amount, 6),
                $income->date,
            ])
            ->first();

        return $best ?? $this->stillToComeIncome($date);
    }

    // "Bills still to come out": the latest income already received on or
    // before the due date (none: the latest received one).
    public function stillToComeIncome(string $date): ?Income
    {
        $received = Income::where('account_id', activeAccountId())
            ->where('received', true)
            ->orderByDesc('date')
            ->orderByDesc('id');

        return (clone $received)->whereDate('date', '<=', $date)->first() ?? $received->first();
    }

    // The incomes it can be chosen to come from: not received, with an
    // amount, on or before the due date.
    public function openIncomes(string $date)
    {
        return Income::where('account_id', activeAccountId())
            ->where('received', false)
            ->where('amount', '>', 0)
            ->whereDate('date', '<=', $date)
            ->withSum('expenses', 'amount')
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    // Added expenses not paid whose income was taken out by a rerun: on the
    // income that works best now. (Part of the rerun: not in the change log.)
    public function placeOrphans(): void
    {
        ChangeRecorder::paused(function () {
            Expense::where('account_id', activeAccountId())
                ->where('added_by_hand', true)
                ->where('paid', false)
                ->whereNull('income_id')
                ->orderBy('date')
                ->orderBy('id')
                ->get()
                ->each(function ($expense) {
                    $income = $this->bestIncome(Carbon::parse($expense->date)->toDateString(), (float) $expense->amount);
                    if ($income) {
                        $expense->update(['income_id' => $income->id]);
                    }
                });
        });
    }
}
