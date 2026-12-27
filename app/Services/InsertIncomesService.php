<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Expense;
use App\Models\Income;

class InsertIncomesService
{
    public function __construct(
        private GetIncomesService $getIncomesService
    ) {}

    // Brings a month's incomes in line with the Income tab (run every time
    // the month's plan is made or re-run):
    // - each pay date of each income is in the plan once (one already there
    //   is kept, with its amount, name and tithe brought up to date unless
    //   it's been received),
    // - one that no longer fits its schedule (e.g. a yearly income moved
    //   from Dec 1 to July 10) is taken out, unless it's been received.
    //   Paid expenses on it stay paid, no longer on an income (as when an
    //   income is deleted),
    // - incomes added by hand (not from the Income tab) are left alone.
    public function insertIncomes(Carbon $date): void
    {
        $generated = $this->getIncomesService->getIncomes($date);

        $existing = Income::where('account_id', activeAccountId())
            ->whereNotNull('planned_income_id')
            ->whereYear('date', $date->year)
            ->whereMonth('date', $date->month)
            ->orderBy('id')
            ->get();

        $kept = [];

        foreach ($generated as $income) {

            // The detail ID is useful for generation,
            // but is not a column in incomes.
            unset($income['planned_income_detail_id']);

            $match = $existing->first(fn ($saved) =>
                ! isset($kept[$saved->id])
                && (int) $saved->planned_income_id === (int) $income['planned_income_id']
                && Carbon::parse($saved->date)->toDateString() === $income['date']
            );

            if (! $match) {
                Income::create($income);
                continue;
            }

            $kept[$match->id] = true;

            if (! $match->received) {
                $match->update([
                    'description' => $income['description'],
                    'amount' => $income['amount'],
                    'tithe' => $income['tithe'],
                    'debit_credit_account_id' => $income['debit_credit_account_id'],
                ]);
            }
        }

        foreach ($existing as $saved) {
            if (isset($kept[$saved->id]) || $saved->received) {
                continue;
            }
            // Unpaid expenses on it are planned again with the rest (one
            // added on the Plan tab is kept, and goes on another income).
            rowByRow(Expense::where('income_id', $saved->id)->where('paid', false)->where('added_by_hand', false));
            rowByRow(Expense::where('income_id', $saved->id), ['income_id' => null]);
            $saved->delete();
        }
    }
}
