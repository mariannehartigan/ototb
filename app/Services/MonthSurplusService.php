<?php

namespace App\Services;

use App\Models\BudgetBalance;
use App\Models\Expense;
use App\Models\Income;
use App\Support\ChangeRecorder;

// The Plan tab's "Month surplus/shortage" balance: each income ticked
// received puts its Remaining (its amount less its expenses) in, and takes it
// out again when unticked. The income remembers what it put in
// (surplus_added), so when its Remaining changes later (a rerun, an expense
// changed or moved) the balance follows.
class MonthSurplusService
{
    public function received(Income $income): void
    {
        $remaining = $this->remaining($income);
        $this->addToBalance($remaining);
        $this->remember($income, $remaining);
    }

    public function unreceived(Income $income): void
    {
        // What it put in (received before there was this balance: nothing).
        $added = $income->surplus_added;
        if ($added !== null) {
            $this->addToBalance(-(float) $added);
        }
        $this->remember($income, null);
    }

    // Each received income whose Remaining is no longer what it put in: the
    // difference goes into (or comes out of) the balance. (Automatic: not in
    // the change log.)
    public function followRemainings(): void
    {
        ChangeRecorder::paused(function () {
            $incomes = Income::where('account_id', activeAccountId())
                ->where('received', true)
                ->whereNotNull('surplus_added')
                ->withSum('expenses', 'amount')
                ->get();

            $change = 0;
            foreach ($incomes as $income) {
                $remaining = round((float) $income->amount - (float) $income->expenses_sum_amount, 2);
                $difference = round($remaining - (float) $income->surplus_added, 2);
                if ($difference) {
                    $change += $difference;
                    $this->remember($income, $remaining);
                }
            }

            $this->addToBalance(round($change, 2));
        });
    }

    private function remaining(Income $income): float
    {
        return round((float) $income->amount
            - (float) Expense::where('income_id', $income->id)->sum('amount'), 2);
    }

    // (forceFill: surplus_added isn't fillable from the page. Saved through
    // the model so Undo can put it back; not in the change log.)
    private function remember(Income $income, ?float $added): void
    {
        ChangeRecorder::paused(fn () => $income->forceFill(['surplus_added' => $added])->save());
    }

    // A new entry (dated today), $change more than the latest.
    private function addToBalance(float $change): void
    {
        if (! round($change, 2)) {
            return;
        }

        $latest = BudgetBalance::latestOf(BudgetBalance::monthSurplus(activeAccountId())->get());

        BudgetBalance::create([
            'is_month_surplus' => true,
            'description' => $latest?->description ?? BudgetBalance::MONTH_SURPLUS_NAME,
            'amount' => round((float) ($latest?->amount ?? 0) + $change, 2),
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
    }
}
