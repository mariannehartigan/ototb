<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\PlannedIncome;
use App\Models\PlannedExpense;
use App\Models\PlannedBudget;
use App\Models\Income;
use App\Models\Expense;
use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Services\MakePlanService;

class HomeController extends Controller
{
  public function __construct(
      private MakePlanService $makePlanService
  ) {}

  public function index() {

    // Logged out: just show the sign-in page. There's no plan to build.
    if (!Auth::check()) {
      return inertia('Home');
    }

    // A user with no account yet (e.g. made before sign-up created one) gets
    // their own, so they have somewhere to put their data.
    if (userAccounts()->isEmpty()) {
      createAccountFor(Auth::user());
      request()->attributes->remove('activeAccount:' . Auth::id());
    }

    $service = app(MakePlanService::class);

    // $service = new MakePlanService();

    // $service->makePlan(Carbon::now());

    // if (!isPlanGenerated()->previousMonth) { $service->makePlan(Carbon::now()->subMonth()); }
    if (!isPlanGenerated()->currentMonth) { $service->makePlan(Carbon::now()); }
    // if (!isPlanGenerated()->nextMonth) { $service->makePlan(Carbon::now()->addMonth()); }

/*     if (!isPlanGenerated()->previousMonth) { makePlan(Carbon::now()->subMonth()); }
    if (!isPlanGenerated()->currentMonth) { makePlan(Carbon::now()); }
    if (!isPlanGenerated()->nextMonth) { makePlan(Carbon::now()->addMonth()); } */

/*     $incomesWithExpenses = Income::with(['expenses' => function ($query) {
      $query->orderBy('position');
    }])->get(); */

    $incomesWithExpenses = Income::with([
      'expenses' => function ($query) {
          $query->orderBy('position');
      }
    ])
    ->where('account_id', activeAccountId())
    ->orderBy('date', 'asc')
    ->get()
    ->each(function ($income) {
      // Remaining = income amount minus the expenses currently assigned to it.
      $income->remaining = round(
        (float) $income->amount - $income->expenses->sum(fn ($expense) => (float) $expense->amount),
        2
      );
    });


// get $plannedFixedExpenses
$today = now()->toDateString();

$plannedFixedExpenses = PlannedExpense::with('plannedExpenseDetails')
    ->where('account_id', activeAccountId())
    ->get()
    ->map(function ($expense) use ($today) {

        $details = $expense->plannedExpenseDetails;

        $validDetails = $details->filter(function ($detail) use ($today) {
            return $detail->effective_date <= $today;
        });

        $currentDetails = collect();

        if ($validDetails->isNotEmpty()) {
            $currentDetails->push(
                $validDetails->sortByDesc('effective_date')->first()
            );
        }

        $futureDetails = $details
            ->filter(function ($detail) use ($today) {
                return $detail->effective_date > $today;
            })
            ->sortBy('effective_date')
            ->values();

        $expense->setAttribute('current_details', $currentDetails->values());
        $expense->setAttribute('future_details', $futureDetails);

        return $expense;
    });

    $plannedBudgets = PlannedBudget::with('plannedBudgetDetails')
        ->where('account_id', activeAccountId())
        ->get()
        ->map(function ($budget) use ($today) {

            $details = $budget->plannedBudgetDetails;

            $validDetails = $details->filter(function ($detail) use ($today) {
                return $detail->first_date_of_change === null ||
                    $detail->first_date_of_change <= $today;
            });

            $currentDetails = collect();

            if ($validDetails->isNotEmpty()) {
                $currentDetails->push(
                    $validDetails->sortByDesc('first_date_of_change')->first()
                );
            }

            $futureDetails = $details
                ->filter(function ($detail) use ($today) {
                    return $detail->first_date_of_change !== null &&
                        $detail->first_date_of_change > $today;
                })
                ->sortBy('first_date_of_change')
                ->values();

            $budget->setAttribute('current_details', $currentDetails->values());
            $budget->setAttribute('future_details', $futureDetails);

            return $budget;
        });

    $plannedBudgetsWeekly = $plannedBudgets
        ->filter(fn ($budget) => $budget->current_details->first()?->frequency === 'weekly')
        ->values();

    $plannedBudgetsMonthly = $plannedBudgets
        ->filter(fn ($budget) => $budget->current_details->first()?->frequency === 'monthly')
        ->values();

    $plannedBudgetsQuarterly = $plannedBudgets
        ->filter(fn ($budget) => $budget->current_details->first()?->frequency === 'quarterly')
        ->values();

    $plannedBudgetsYearly = $plannedBudgets
        ->filter(fn ($budget) => $budget->current_details->first()?->frequency === 'yearly')
        ->values();

    $plannedBudgetsOneTime = $plannedBudgets
        ->filter(fn ($budget) => $budget->current_details->first()?->frequency === 'onetime')
        ->values();

    
    return inertia('Home', [
      'settings' => Setting::with('settingChanges')->where('account_id', activeAccountId())->get(),
      'plannedIncomes' => PlannedIncome::with('plannedIncomeDetails')->where('account_id', activeAccountId())->get(),
      'plannedFixedExpenses' => $plannedFixedExpenses,
      'plannedBudgetsWeekly' => $plannedBudgetsWeekly,
      'plannedBudgetsMonthly' => $plannedBudgetsMonthly,
      'plannedBudgetsQuarterly' => $plannedBudgetsQuarterly,
      'plannedBudgetsYearly' => $plannedBudgetsYearly,
      'plannedBudgetsOneTime' => $plannedBudgetsOneTime,
      'incomes' => Income::where('account_id', activeAccountId())
        ->withSum('expenses', 'amount')
        ->get()
        ->each(function ($income) {
          $income->remaining = round((float) $income->amount - (float) $income->expenses_sum_amount, 2);
        }),
      'expenses' => Expense::where('account_id', activeAccountId())->get(),
      'incomesWithExpenses' => $incomesWithExpenses,
      'budgetBalances' => $this->budgetBalances(),
      'creditAccounts' => $this->latestAccounts('credit'),
      // All the debit and credit accounts (debit first), for the From Account dropdown.
      'debitCreditAccounts' => DebitCreditAccount::where('account_id', activeAccountId())
        ->orderByRaw("type = 'credit'")
        ->orderBy('id')
        ->get(['id', 'description', 'type']),
      'bottomLine' => $this->bottomLine(),
      // Accounts the logged-in user can see, for the Account menu
      // (editable first, read-only last).
      'accounts' => userAccounts()->map(fn ($account) => [
        'id' => $account->id,
        'description' => $account->description,
        'readonly' => (bool) $account->pivot->readonly,
      ]),
      // The account whose data is shown. Read only: nothing can be changed.
      'activeAccount' => activeAccount() ? [
        'id' => activeAccount()->id,
        'description' => activeAccount()->description,
        'readonly' => activeAccountIsReadonly(),
      ] : null,
    ]);
  }

  // The debit account's balance, and what's left of it after:
  // - unpaid expenses (other than budgets) on incomes marked received,
  // - every budget's current amount,
  // - every credit account's current amount.
  // "Just bills" takes off only the unpaid expenses.
  // For now there's only one debit account: the first one.
  private function bottomLine(): ?array {

    $debitAccount = $this->latestAccounts('debit')->first();

    if (!$debitAccount) {
      return null;
    }

    $debitAccount = (object) $debitAccount;

    $unpaidBills = Expense::where('account_id', activeAccountId())
      ->where('paid', false)
      ->whereNull('planned_budget_id')
      ->where('is_weekly_budget', false)
      ->whereHas('income', fn ($query) => $query->where('received', true))
      ->sum('amount');

    $budgets = $this->budgetBalances()->sum('amount');
    $credit = $this->latestAccounts('credit')->sum('amount');

    return [
      'accountId' => $debitAccount->id,
      'description' => $debitAccount->description,
      'balance' => round((float) $debitAccount->amount, 2),
      'balanceAfterBillsAndBudget' => round(
        (float) $debitAccount->amount - (float) $unpaidBills - (float) $budgets - (float) $credit,
        2
      ),
      'justBills' => round((float) $debitAccount->amount - (float) $unpaidBills, 2),
    ];
  }

  // Each account of this type with its most recent amount and date,
  // in the order the accounts were added.
  private function latestAccounts(string $type) {

    return DebitCreditAccount::with('balances')
      ->where('account_id', activeAccountId())
      ->where('type', $type)
      ->orderBy('id')
      ->get()
      ->map(function ($account) {
        $latest = $account->latestBalance();
        return [
          'id' => $account->id,
          'description' => $account->description,
          'type' => $account->type,
          'amount' => $latest ? (float) $latest->amount : 0.0,
          'date' => $latest?->date?->toDateString(),
        ];
      });
  }

  // The most recent budget balance entry for each planned budget (latest date;
  // on the same date, the one added last). Planned budgets made before budget
  // balances existed get their first entry here.
  private function budgetBalances() {

    PlannedBudget::where('account_id', activeAccountId())
      ->whereDoesntHave('budgetBalances')
      ->get()
      ->each(fn ($plannedBudget) => BudgetBalance::create([
        'planned_budget_id' => $plannedBudget->id,
        'description' => $plannedBudget->description,
        'account_id' => $plannedBudget->account_id,
      ]));

    return BudgetBalance::where('account_id', activeAccountId())
      ->orderBy('planned_budget_id')
      ->get()
      ->groupBy('planned_budget_id')
      ->map(fn ($entries) => $entries
        ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
        ->first())
      ->values();
  }
}
