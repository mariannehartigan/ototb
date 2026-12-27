<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Expense;
use App\Support\ChangeRecorder;

class MakePlanService
{
    public function __construct(
        private InsertIncomesService $insertIncomesService,
        private GetExpensesService $getExpensesService,
        private AddTithesService $addTithesService,
        private InitialExpenseAssignmentService $initialExpenseAssignmentService,
        private BalanceExpensesService $balanceExpensesService,
        private InsertExpensesIntoDatabaseService $insertExpensesIntoDatabaseService,
        private AddedExpenseService $addedExpenseService,
    ) {}

    // Making or re-running the plan writes incomes and expenses by itself, so
    // none of it goes in the Change Log (only what the user changed does).
    public function makePlan(Carbon $date): void {
        ChangeRecorder::paused(fn () => $this->makePlanUnrecorded($date));
    }

    private function makePlanUnrecorded(Carbon $date): void {
        // Already planned (e.g. an income, bill or budget item was added
        // this month): plan it again, not a second copy on top.
        $planned = \App\Models\Expense::where('account_id', activeAccountId())
            ->whereDate('month_year', $date->copy()->startOfMonth()->toDateString())
            ->exists();
        if ($planned) {
            $this->rerunPlanUnrecorded($date);
            return;
        }

        $this->insertIncomesService->insertIncomes($date);

        // No income this month (e.g. a new account with nothing entered yet):
        // there's nothing to plan bills and budgets around, so stop here.
        $hasIncome = \App\Models\Income::where('account_id', activeAccountId())
            ->whereYear('date', $date->year)
            ->whereMonth('date', $date->month)
            ->exists();
        if (!$hasIncome) {
            return;
        }

        $expenses = $this->getExpensesService->getExpenses($date);
        $expenses = $this->addTithesService->addTithes($date, $expenses);
        $expenses = $this->initialExpenseAssignmentService->initialExpenseAssignment($date, $expenses);
        // Tithe expenses come off their incomes' Tithes (before the balancing,
        // so it sees the Tithes' amounts, and again after, as it moves things).
        $expenses = $this->addTithesService->settleTithes($date, $expenses, final: false);
        $expenses = $this->balanceExpensesService->balanceExpenses($date, $expenses);
        $expenses = $this->addTithesService->settleTithes($date, $expenses, final: true);
        $this->insertExpensesIntoDatabaseService->insertExpensesIntoDatabase($expenses);
        $this->addedExpenseService->placeOrphans();
    }


    // Redoes a month's plan from scratch (the Plan tab's "Rerun this month's
    // plan"): every income not received and every expense not paid that month
    // is taken out, then the month is planned again from the Income, Bills and
    // Budget tabs. Paid expenses on an income taken out stay paid, no longer on
    // an income. Later months that already have a plan are re-run after it.
    public function redoMonth(Carbon $month): void {
        ChangeRecorder::paused(function () use ($month) {
            $monthStart = $month->copy()->startOfMonth();

            DB::transaction(function () use ($monthStart) {
                $incomeIds = \App\Models\Income::where('account_id', activeAccountId())
                    ->whereYear('date', $monthStart->year)
                    ->whereMonth('date', $monthStart->month)
                    ->where('received', false)
                    ->pluck('id');

                // (Not one added on the Plan tab: it's kept.)
                rowByRow(Expense::where('account_id', activeAccountId())
                    ->where('paid', false)
                    ->where('added_by_hand', false)
                    ->where(fn ($query) => $query
                        ->whereDate('month_year', $monthStart->toDateString())
                        ->orWhereIn('income_id', $incomeIds)));
                rowByRow(Expense::whereIn('income_id', $incomeIds), ['income_id' => null]);
                rowByRow(\App\Models\Income::whereIn('id', $incomeIds));
            });

            $this->makePlanUnrecorded($monthStart);

            $laterMonths = Expense::where('account_id', activeAccountId())
                ->whereDate('month_year', '>', $monthStart->toDateString())
                ->distinct()
                ->orderBy('month_year')
                ->pluck('month_year')
                ->map(fn ($monthYear) => Carbon::parse($monthYear)->startOfMonth()->toDateString())
                ->unique();

            foreach ($laterMonths as $month) {
                $this->rerunPlanUnrecorded(Carbon::parse($month));
            }
        });
    }

    // Re-runs the plan for the current month and every later month that already
    // has a plan (in order, since each month depends on the one before).
    public function rerunPlans(): void {
        ChangeRecorder::paused(fn () => $this->rerunPlansUnrecorded());
    }

    private function rerunPlansUnrecorded(): void {

        $currentMonth = Carbon::now()->startOfMonth();

        $months = Expense::where('account_id', activeAccountId())
            ->whereDate('month_year', '>=', $currentMonth->toDateString())
            ->distinct()
            ->orderBy('month_year')
            ->pluck('month_year')
            ->map(fn ($monthYear) => Carbon::parse($monthYear)->startOfMonth()->toDateString())
            ->unique();

        foreach ($months as $month) {
            $this->rerunPlan(Carbon::parse($month));
        }
    }


    // Re-runs one month's plan:
    // - incomes are brought in line with the Income tab (received ones are
    //   kept as they are; see InsertIncomesService),
    // - paid expenses are kept as they are (nothing happens to them),
    // - unpaid expenses are deleted and generated again. Amounts already paid are
    //   taken off what's generated, so a paid expense isn't planned twice.
    public function rerunPlan(Carbon $date): void {
        ChangeRecorder::paused(fn () => $this->rerunPlanUnrecorded($date));
    }

    private function rerunPlanUnrecorded(Carbon $date): void {

        $monthStart = $date->copy()->startOfMonth();

        DB::transaction(function () use ($monthStart) {

            // (Not one added on the Plan tab: it's kept, on its income.)
            rowByRow(Expense::where('account_id', activeAccountId())
                ->whereDate('month_year', $monthStart->toDateString())
                ->where('paid', false)
                ->where('added_by_hand', false));

            $this->insertIncomesService->insertIncomes($monthStart);

            $paidExpenses = Expense::where('account_id', activeAccountId())
                ->whereDate('month_year', $monthStart->toDateString())
                ->where('paid', true)
                ->get();

            $expenses = $this->getExpensesService->getExpenses($monthStart);
            $expenses = $this->addTithesService->addTithes($monthStart, $expenses);
            $expenses = $this->takeOffPaidAmounts($expenses, $paidExpenses);

            // Added on the Plan tab and not paid: stays on its income, and
            // counts toward its Remaining like a paid one (nothing is taken
            // off a bill for it).
            $paidExpenses = $paidExpenses->concat(Expense::where('account_id', activeAccountId())
                ->whereDate('month_year', $monthStart->toDateString())
                ->where('paid', false)
                ->where('added_by_hand', true)
                ->whereNotNull('income_id')
                ->get());

            // Paid expenses stay on their incomes and count toward their Remaining,
            // but aren't moved, split or inserted again.
            foreach ($paidExpenses as $paid) {
                $expenses[] = [
                    'description' => $paid->description,
                    'amount' => (float) $paid->amount,
                    'date' => Carbon::parse($paid->date)->toDateString(),
                    'tithe' => (bool) $paid->tithe,
                    'automatically_generated_tithe' => (bool) $paid->automatically_generated_tithe,
                    'tithe_ratio' => (float) $paid->amount > 0 ? (float) $paid->tithe_part / (float) $paid->amount : 0,
                    'income_id' => $paid->income_id,
                    'already_saved' => true,
                ];
            }

            $expenses = $this->initialExpenseAssignmentService->initialExpenseAssignment($monthStart, $expenses);
            $expenses = $this->addTithesService->settleTithes($monthStart, $expenses, final: false);
            $expenses = $this->balanceExpensesService->balanceExpenses($monthStart, $expenses);
            $expenses = $this->addTithesService->settleTithes($monthStart, $expenses, final: true);

            $this->insertExpensesIntoDatabaseService->insertExpensesIntoDatabase(
                array_values(array_filter($expenses, fn ($expense) => empty($expense['already_saved'])))
            );

            $this->addedExpenseService->placeOrphans();
        });
    }


    // Reduces generated expenses by what has already been paid for the same thing
    // (same bill / budget / tithe and due date). Split pieces are added together.
    private function takeOffPaidAmounts(array $expenses, $paidExpenses): array {

        $paidCents = [];
        $paidFromSavings = [];

        foreach ($paidExpenses as $paid) {
            $key = $this->matchKey([
                'planned_expense_id' => $paid->planned_expense_id,
                'planned_budget_id' => $paid->planned_budget_id,
                'is_weekly_budget' => $paid->is_weekly_budget,
                'weekly_budget_id' => $paid->weekly_budget_id,
                'automatically_generated_tithe' => $paid->automatically_generated_tithe,
                'description' => $paid->description,
                'date' => Carbon::parse($paid->date)->toDateString(),
            ]);
            $paidCents[$key] = ($paidCents[$key] ?? 0) + (int) round((float) $paid->amount * 100);

            // A fifth weekly budget paid from the 5-Friday savings: it's
            // there already (it has no amount to take off).
            if ($paid->from_five_week_savings !== null) {
                $paidFromSavings[$key] = true;
            }
        }

        foreach ($expenses as $index => $expense) {
            if (isset($expense['from_five_week_savings']) && !empty($paidFromSavings[$this->matchKey($expense)])) {
                unset($expenses[$index]);
            }
        }

        foreach ($expenses as $index => $expense) {

            $key = $this->matchKey($expense);

            if (empty($paidCents[$key])) {
                continue;
            }

            $cents = (int) round((float) ($expense['amount'] ?? 0) * 100);
            $taken = min($cents, $paidCents[$key]);
            $paidCents[$key] -= $taken;

            if ($cents - $taken <= 0) {
                unset($expenses[$index]);
            } else {
                $expenses[$index]['amount'] = ($cents - $taken) / 100;
            }
        }

        return array_values($expenses);
    }


    private function matchKey(array $expense): string {

        $date = $expense['date'];

        if (!empty($expense['planned_expense_id'])) {
            return "bill|{$expense['planned_expense_id']}|$date";
        }
        if (!empty($expense['automatically_generated_tithe'])) {
            return "tithe|$date";
        }
        if (!empty($expense['is_weekly_budget'])) {
            // Each weekly budget separately (no id: the first one).
            return 'weeklybudget|' . ($expense['weekly_budget_id'] ?? '') . "|$date";
        }
        if (!empty($expense['planned_budget_id'])) {
            return "budget|{$expense['planned_budget_id']}|$date";
        }

        return 'other|' . ($expense['description'] ?? '') . "|$date";
    }
}
