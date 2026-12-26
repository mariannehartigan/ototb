<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\PlannedIncome;
use App\Models\PlannedExpense;
use App\Models\PlannedBudget;
use App\Models\WeeklyBudget;
use App\Models\Income;
use App\Models\Expense;
use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;
use App\Models\ChangeLog;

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

    // Viewed now, for the My accounts menu's order. (Not in accountData,
    // which loads accounts in the background without them being looked at.)
    Auth::user()->accounts()->updateExistingPivot(activeAccountId(), ['last_viewed_at' => now()]);

    return inertia('Home', $this->pageProps());
  }

  // One account's page data, as JSON, without switching to it: the account
  // tabs load the other accounts' data in the background, so switching to one
  // shows it straight away (see AccountTabs.vue).
  public function accountData(int $account) {
    $picked = userAccounts()->firstWhere('id', $account);
    abort_unless($picked, 403);

    // Everything below (activeAccountId() and so on) is for that account,
    // for this request only.
    request()->attributes->set('activeAccount:' . Auth::id(), $picked);

    return response()->json($this->pageProps());
  }

  // The Home page's data for the active account (making this month's plan
  // first, if it hasn't been made yet).
  private function pageProps(): array {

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


    
    // Who can change each of the user's accounts (for the tabs).
    $editorIds = \Illuminate\Support\Facades\DB::table('account_user')
      ->whereIn('account_id', userAccounts()->pluck('id'))
      ->where('readonly', false)
      ->get(['account_id', 'user_id'])
      ->groupBy('account_id')
      ->map(fn ($rows) => $rows->pluck('user_id'));

    return [
      'settings' => Setting::with('settingChanges')->where('account_id', activeAccountId())->get(),
      'plannedIncomes' => PlannedIncome::with('plannedIncomeDetails')->where('account_id', activeAccountId())->get(),
      'plannedFixedExpenses' => $plannedFixedExpenses,
      // Every budget item with all its details, for the Budget tab.
      // The extra weekly budgets (the first one is on the settings).
      'weeklyBudgets' => WeeklyBudget::where('account_id', activeAccountId())->orderBy('id')->get(),
      'plannedBudgets' => PlannedBudget::with('plannedBudgetDetails')
        ->where('account_id', activeAccountId())
        ->orderBy('budget_position')
        ->orderBy('id')
        ->get(),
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
      'debitAccounts' => $this->latestAccounts('debit'),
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
        // Who can change it (user ids): the tabs show the accounts of the
        // people whose account is being viewed (see AccountTabs.vue).
        'editorIds' => $editorIds->get($account->id, collect())->values(),
        // When this user last viewed it (seconds), or null if never.
        'lastViewed' => $account->pivot->last_viewed_at ? strtotime($account->pivot->last_viewed_at) : null,
      ]),
      // The Change Log tab: the latest changes to this account, newest first.
      'changeLogs' => ChangeLog::with('user:id,name')
        ->where('account_id', activeAccountId())
        ->orderByDesc('id')
        ->limit(500)
        ->get()
        ->map(fn ($log) => [
          'id' => $log->id,
          'at' => $log->created_at?->toIso8601String(),
          'user' => $log->user?->name ?? '(removed user)',
          'section' => $log->section,
          'item' => $log->item,
          'action' => $log->action,
          'changes' => $log->changes ?? [],
        ]),
      // The account whose data is shown. Read only: nothing can be changed.
      'activeAccount' => activeAccount() ? [
        'id' => activeAccount()->id,
        'description' => activeAccount()->description,
        'readonly' => activeAccountIsReadonly(),
        // When it was made (seconds), so the browser's set-up progress for
        // an old account with the same id isn't used for this one.
        'created' => activeAccount()->created_at?->timestamp,
      ] : null,
    ];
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
