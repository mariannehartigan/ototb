<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Expense;
use App\Models\Income;
use App\Services\BudgetLinePaymentService;
use App\Services\MonthSurplusService;
use App\Support\ChangeRecorder;

class IncomeController extends Controller
{
    public function store(Request $request)
    {
        //
    }

    public function update(Request $request, income $income)
    {
        abort_unless((int) $income->account_id === activeAccountId(), 403);

        DB::transaction(function () use ($request, $income) {
            $wasReceived = (bool) $income->received;

            $income->update($request->all());

            // Just received: its Tithe, weekly budgets and budget items are
            // paid too, and each goes into its balance on the right (the Plan
            // tab's Balances). Unticked again (e.g. ticked by mistake): they're
            // unpaid and come back out. And its Remaining goes into (or comes
            // out of) Month surplus/shortage.
            if (! $wasReceived && $income->received) {
                $this->payBudgetLines($income, paid: true);
                app(MonthSurplusService::class)->received($income);
            } elseif ($wasReceived && ! $income->received) {
                $this->payBudgetLines($income, paid: false);
                app(MonthSurplusService::class)->unreceived($income);
            }
        });

        return back();
    }

    // Ticks the income's budget lines (its Tithe, weekly budgets and budget
    // items; not its bills) paid (or unpaid), into (or out of) their balances.
    private function payBudgetLines(Income $income, bool $paid): void
    {
        $lines = Expense::where('income_id', $income->id)
            ->where('paid', ! $paid)
            ->where(fn ($query) => $query->where('automatically_generated_tithe', true)
                ->orWhere('is_weekly_budget', true)
                ->orWhereNotNull('planned_budget_id'))
            ->get();

        if ($lines->isEmpty()) {
            return;
        }

        // (One by one, so Undo can put each back; not in the change log, as
        // ticking the income is.)
        ChangeRecorder::paused(fn () => $lines->each(fn ($line) => $line->update(['paid' => $paid])));

        app(BudgetLinePaymentService::class)->changed($lines, $paid);
    }
}
