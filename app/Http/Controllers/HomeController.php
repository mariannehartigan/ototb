<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\WeeklyBudgetRelease;
use App\Models\PlannedIncome;
use App\Models\PlannedExpense;
use App\Models\PlannedBudget;
use App\Models\PlannedBudgetDetail;
use App\Models\WeeklyBudget;
use App\Models\Income;
use App\Models\Expense;
use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;
use App\Models\ChangeLog;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Services\MakePlanService;
use App\Services\AddTithesService;
use App\Services\WeeklyBudgetReleaseService;
use App\Services\MonthSurplusService;

class HomeController extends Controller
{
  public function __construct(
      private MakePlanService $makePlanService
  ) {}

  // Budget's and Credit's changes of the last 25 hours, gathered as their
  // lines are (budgetBalances, latestAccounts('credit')): the Plan tab's
  // Recent changes, newest first. (By key: the lines may be gathered twice.)
  private array $recent = [];

  private function recentChanges(): array {
    $recent = array_values($this->recent);
    usort($recent, fn ($a, $b) => strcmp($b['at'], $a['at']) ?: strcmp($b['key'], $a['key']));
    return $recent;
  }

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

  // The Home page's data for the active account (making this month's and
  // next month's plans first, if they haven't been made yet).
  private function pageProps(): array {

    $service = app(MakePlanService::class);

    // $service = new MakePlanService();

    // $service->makePlan(Carbon::now());

    // if (!isPlanGenerated()->previousMonth) { $service->makePlan(Carbon::now()->subMonth()); }
    if (!isPlanGenerated()->currentMonth) { $service->makePlan(Carbon::now()); }
    if (!isPlanGenerated()->nextMonth) { $service->makePlan(Carbon::now()->startOfMonth()->addMonth()); }

    // Budget days that have come: each weekly budget goes from its tally
    // into its items' balances.
    // (e.g. "Weekly Budget January 1st was applied": shown at the top of the
    // Change Log column, see budgetNotices.)
    app(WeeklyBudgetReleaseService::class)->releaseDueBudgets();

    // A received income's Remaining changed since it went into Month
    // surplus/shortage (e.g. a rerun): the balance follows.
    app(MonthSurplusService::class)->followRemainings();

/*     if (!isPlanGenerated()->previousMonth) { makePlan(Carbon::now()->subMonth()); }
    if (!isPlanGenerated()->currentMonth) { makePlan(Carbon::now()); }
    if (!isPlanGenerated()->nextMonth) { makePlan(Carbon::now()->addMonth()); } */

/*     $incomesWithExpenses = Income::with(['expenses' => function ($query) {
      $query->orderBy('position');
    }])->get(); */

    // Each income's expenses, in groups: its Tithe, the bills, then the
    // budget items from the least often to the most often (one-time, yearly,
    // quarterly, monthly), then its weekly budgets. Within a group: in the
    // order they were dragged into (made by the plan: none yet), then by date.
    $incomesWithExpenses = Income::with([
      'expenses' => function ($query) {
          $query->orderBy('position')
            ->orderBy('date')
            ->orderBy('id');
      }
    ])
    ->where('account_id', activeAccountId())
    ->orderBy('date', 'asc')
    ->get();

    // Each budget item line's frequency (from the details it was made from).
    $budgetFrequencies = PlannedBudgetDetail::whereIn(
      'id',
      $incomesWithExpenses->flatMap->expenses->pluck('planned_budget_detail_id')->filter()->unique()
    )->pluck('frequency', 'id');

    $group = function ($expense) use ($budgetFrequencies) {
      if ($expense->automatically_generated_tithe) return 0;
      if ($expense->is_weekly_budget) return 7;
      if (! $expense->planned_budget_id) return 1;
      return [
        'onetime' => 2, 'yearly' => 3, 'quarterly' => 4, 'monthly' => 5, 'weekly' => 6,
      ][$budgetFrequencies[$expense->planned_budget_detail_id] ?? ''] ?? 2;
    };

    $incomesWithExpenses->each(function ($income) use ($group) {
      // (A stable sort: the order above is kept within each group.)
      $income->setRelation('expenses', $income->expenses
        ->sortBy(fn ($expense) => $group($expense), SORT_NUMERIC)
        ->values());

      // Remaining = income amount minus the expenses currently assigned to it.
      $income->remaining = round(
        (float) $income->amount - $income->expenses->sum(fn ($expense) => (float) $expense->amount),
        2
      );
    });

    $this->explainSmallTithes($incomesWithExpenses);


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
      // (After those two: gathered with them.)
      'recentChanges' => $this->recentChanges(),
      // Reconcile Expense's stores, the most picked first.
      'stores' => \App\Models\Store::forAccount(activeAccountId()),
      // All the debit and credit accounts (debit first), for the From Account dropdown.
      'debitCreditAccounts' => DebitCreditAccount::where('account_id', activeAccountId())
        ->orderByRaw("type = 'credit'")
        ->orderBy('id')
        // (uses: how many expenses were reconciled from it.)
        ->select(['id', 'description', 'type'])
        ->withCount(['receipts as uses'])
        ->get(),
      'bottomLines' => $this->bottomLines(),
      // "Weekly Budget December 30th was applied" for the top of the Change
      // Log column: the ones applied in the last day and not closed (the
      // page keeps each until the end of the day it was applied, or an hour
      // if that's sooner than an hour away).
      'budgetNotices' => WeeklyBudgetRelease::where('account_id', activeAccountId())
        ->whereNotNull('message')
        ->whereNull('dismissed_at')
        ->where('created_at', '>=', now()->subHours(25))
        ->orderBy('created_at')
        ->orderBy('id')
        ->get()
        ->map(fn ($release) => ['id' => $release->id, 'text' => $release->message, 'at' => $release->created_at->toIso8601String()])
        ->values(),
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
      // The Change Log tab: the latest changes to this account, newest first:
      // the latest 500, and the latest 500 of the Data tab's (all but the
      // Plan's: its column lists those), which the Plan's can crowd out.
      // (undo: 'can' for the person's own change Undo can still put back,
      // 'done' once it has been; null otherwise.)
      'changeLogs' => ChangeLog::with(['user:id,name', 'undoAction:id,user_id,undoable,undone_at'])
        ->where('account_id', activeAccountId())
        ->where(fn ($query) => $query
          ->whereIn('id', ChangeLog::select('id')->fromSub(
            ChangeLog::select('id')->where('account_id', activeAccountId())->orderByDesc('id')->limit(500), 'latest'))
          ->orWhereIn('id', ChangeLog::select('id')->fromSub(
            ChangeLog::select('id')->where('account_id', activeAccountId())->where('section', '!=', 'Plan')->orderByDesc('id')->limit(500), 'latestData')))
        ->orderByDesc('id')
        ->get()
        ->map(fn ($log) => [
          'id' => $log->id,
          'at' => $log->created_at?->toIso8601String(),
          'user' => $log->user?->name ?? '(removed user)',
          'section' => $log->section,
          'item' => $log->item,
          'action' => $log->action,
          'changes' => $log->changes ?? [],
          'undoActionId' => $log->undo_action_id,
          'undo' => match (true) {
            ! $log->undoAction || $log->undoAction->user_id !== Auth::id() || ! $log->undoAction->undoable => null,
            (bool) $log->undoAction->undone_at => 'done',
            default => 'can',
          },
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

  // A Tithe less than 10% of its income gets a tithe_note (its tooltip on the
  // Plan tab) listing what came off it: bills and budget items marked tithe,
  // and tithe items in weekly budgets. Each comes off its own income's Tithe
  // first, then the next ones down, then up (AddTithesService::distribute).
  private function explainSmallTithes($incomes): void {
    $setting = Setting::where('account_id', activeAccountId())->first();
    if (! $setting?->tithe) {
      return;
    }

    $money = fn ($cents) => '$' . number_format($cents / 100, 2);

    foreach ($incomes->groupBy(fn ($income) => substr((string) $income->date, 0, 7)) as $month => $ofMonth) {
      $titheIncomes = $ofMonth
        ->filter(fn ($income) => ($setting->tithe_all_incomes || $income->tithe) && (float) $income->amount > 0)
        ->sortBy(fn ($income) => sprintf('%s|%012d', substr((string) $income->date, 0, 10), $income->id))
        ->values();
      if ($titheIncomes->isEmpty()) {
        continue;
      }

      $tithePositions = $titheIncomes->map(fn ($income) => ['id' => $income->id, 'date' => substr((string) $income->date, 0, 10)])->all();
      $position = array_flip(array_column($tithePositions, 'id'));
      $incomeDates = $ofMonth->mapWithKeys(fn ($income) => [$income->id => substr((string) $income->date, 0, 10)])->all();
      $shares = AddTithesService::shares($titheIncomes->map(fn ($income) => (int) round((float) $income->amount * 100))->all());

      // The month's tithe expenses, as the plan took them off.
      $items = [];
      $labels = [];
      $expenses = Expense::where('account_id', activeAccountId())
        ->whereDate('month_year', $month . '-01')
        ->where('automatically_generated_tithe', false)
        ->orderBy('date')
        ->orderBy('id')
        ->get();
      foreach ($expenses as $expense) {
        $cents = AddTithesService::titheCents([
          'amount' => $expense->amount,
          'tithe' => $expense->tithe,
          'tithe_ratio' => (float) $expense->amount > 0 ? (float) $expense->tithe_part / (float) $expense->amount : 0,
        ]);
        if ($cents <= 0) {
          continue;
        }
        $items[] = AddTithesService::startOf($expense->income_id, $position, $tithePositions, $incomeDates) + ['cents' => $cents];
        $labels[] = [
          'name' => $expense->tithe ? $expense->description : "tithe items in {$expense->description}",
          'income' => $incomeDates[$expense->income_id] ?? null,
        ];
      }

      [, $taken] = AddTithesService::distribute($shares, $items);

      foreach ($titheIncomes as $key => $income) {
        $tithe = $income->expenses->firstWhere('automatically_generated_tithe', true);

        // (A cent less is just rounding.)
        if (! $tithe || (float) $tithe->amount >= round((float) $income->amount * 0.1, 2) - 0.01) {
          continue;
        }

        $lines = [];
        foreach ($taken as $item => $byTithe) {
          if (empty($byTithe[$key])) {
            continue;
          }
          $line = "{$labels[$item]['name']} {$money($byTithe[$key])}";
          if ($byTithe[$key] < $items[$item]['cents']) {
            $line .= " (of {$money($items[$item]['cents'])})";
          }
          if ($labels[$item]['income'] !== substr((string) $income->date, 0, 10)) {
            $line .= $labels[$item]['income']
              ? ' (under the ' . Carbon::parse($labels[$item]['income'])->format('F j') . ' income)'
              : ' (from last month)';
          }
          $lines[] = $line;
        }

        if ($lines) {
          $tithe->setAttribute('tithe_note', implode(', ', $lines));
        }
      }
    }
  }

  // A bottom line for each debit (bank) account: its balance, and what's
  // left of it after
  // - its unpaid expenses (other than budgets) on incomes marked received,
  // - its budgets' current amounts,
  // and, on the first account only, everything that isn't from a bank
  // account: bills on a credit card (or with no account), budgets with no
  // bank account (and the Tithe, Month surplus/shortage and lines typed in
  // on the Plan tab), and every credit account's current amount.
  // "Just bills" takes off only the unpaid expenses.
  // Whose a bill or budget is: its From Account (a weekly item's: its weekly
  // budget's), by the bank account's name.
  private function bottomLines(): array {

    $debits = $this->latestAccounts('debit')->values();
    if ($debits->isEmpty()) {
      return [];
    }
    // (Looked up afresh: this can run for another account in the same request.)
    $this->budgetAccounts = null;
    $first = $debits->first()['description'];
    $names = $debits->pluck('description');
    $bankOf = fn (?string $name) => ($name !== null && $names->contains($name)) ? $name : $first;

    $unpaidBills = Expense::where('account_id', activeAccountId())
      ->where('paid', false)
      ->whereNull('planned_budget_id')
      ->where('is_weekly_budget', false)
      ->whereHas('income', fn ($query) => $query->where('received', true))
      ->get(['account_taken_from', 'amount'])
      ->groupBy(fn ($expense) => $bankOf($expense->account_taken_from))
      ->map(fn ($expenses) => $expenses->sum('amount'));

    $budgets = $this->budgetBalances()
      ->groupBy(fn ($balance) => $bankOf($this->bankAccountOfBudget($balance)))
      ->map(fn ($balances) => $balances->sum('amount'));

    $credit = $this->latestAccounts('credit')->sum('amount');

    return $debits->map(function ($debit) use ($first, $unpaidBills, $budgets, $credit, $debits) {
      $isFirst = $debit['description'] === $first;
      $bills = (float) ($unpaidBills[$debit['description']] ?? 0);
      $itsBudgets = (float) ($budgets[$debit['description']] ?? 0);
      $itsCredit = $isFirst ? (float) $credit : 0.0;
      $balance = (float) $debit['amount'];

      return [
        'accountId' => $debit['id'],
        'description' => $debit['description'],
        // The one that also takes off what isn't from a bank account (when
        // there are others).
        'first' => $isFirst,
        'several' => $debits->count() > 1,
        'balance' => round($balance, 2),
        'balanceAfterBillsAndBudget' => round($balance - $bills - $itsBudgets - $itsCredit, 2),
        'justBills' => round($balance - $bills, 2),
        // What's taken off (for the tooltips that show how).
        'unpaidBills' => round($bills, 2),
        'budgets' => round($itsBudgets, 2),
        'credit' => round($itsCredit, 2),
      ];
    })->all();
  }

  // The bank account a budget balance comes out of, by name (null: none,
  // e.g. the Tithe, Month surplus/shortage, a line typed in on the Plan tab):
  // a budget item's From Account now; a weekly one's (and a weekly budget's
  // tally and 5-week savings): its weekly budget's account.
  private function bankAccountOfBudget($balance): ?string {
    if ($balance->is_tithe || $balance->is_month_surplus || $balance->is_plan_only) {
      return null;
    }
    if ($balance->is_five_week_savings || $balance->is_weekly_budget_tally) {
      return $this->weeklyBudgetAccount($balance->weekly_budget_id);
    }
    if (! $balance->planned_budget_id) {
      return null;
    }

    $this->budgetAccounts ??= PlannedBudget::with('plannedBudgetDetails')
      ->where('account_id', activeAccountId())
      ->get()
      ->mapWithKeys(function ($plannedBudget) {
        $today = now()->toDateString();
        $details = $plannedBudget->plannedBudgetDetails;
        // The detail in effect today (else the first one).
        $now = $details
          ->filter(fn ($detail) => ! $detail->first_date_of_change || substr((string) $detail->first_date_of_change, 0, 10) <= $today)
          ->sortBy(fn ($detail) => sprintf('%s|%012d', substr((string) $detail->first_date_of_change, 0, 10), $detail->id))
          ->last() ?? $details->sortBy('id')->first();

        return [$plannedBudget->id => $now?->frequency === 'weekly'
          ? $this->weeklyBudgetAccount($plannedBudget->weekly_budget_id)
          : $now?->account_taken_from];
      });

    return $this->budgetAccounts[$balance->planned_budget_id] ?? null;
  }
  private ?\Illuminate\Support\Collection $budgetAccounts = null;

  // A weekly budget's account (null: the first one, set in its settings).
  private function weeklyBudgetAccount(?int $weeklyBudgetId): ?string {
    return $weeklyBudgetId
      ? WeeklyBudget::where('account_id', activeAccountId())->whereKey($weeklyBudgetId)->value('account_taken_from')
      : Setting::where('account_id', activeAccountId())->value('weekly_budget_account');
  }

  // Each account of this type with its most recent amount and date,
  // in the order the accounts were added.
  private function latestAccounts(string $type) {

    return DebitCreditAccount::with('balances.user:id,name')
      ->where('account_id', activeAccountId())
      ->where('type', $type)
      ->orderBy('id')
      ->get()
      ->map(function ($account) {
        $latest = $account->latestBalance();
        $rows = \App\Support\BalanceHistory::of($account->balances);
        if ($account->type === 'credit') {
          foreach (\App\Support\BalanceHistory::recent($rows, 'Credit', $account->description, 'credit') as $change) {
            $this->recent[$change['key']] = $change;
          }
        }
        return [
          'id' => $account->id,
          'description' => $account->description,
          'type' => $account->type,
          'amount' => $latest ? (float) $latest->amount : 0.0,
          'date' => $latest?->date?->toDateString(),
          // (Nothing to show in the column at the right: no arrow.)
          'has_changes' => \App\Support\BalanceHistory::rowsHaveChanges($rows),
          // Its latest changes, shown straight away when they're opened.
          'history_preview' => array_slice($rows, 0, \App\Support\BalanceHistory::PREVIEW),
          // (Credit: its statement, typed in on the Current tab.)
          'due_date' => $account->due_date?->toDateString(),
          'statement_balance' => $account->statement_balance !== null ? (float) $account->statement_balance : null,
          'minimum_payment' => $account->minimum_payment !== null ? (float) $account->minimum_payment : null,
          // (What it is, from Add an account, and what goes with it.)
          'kind' => $account->kind,
          'interest_rate' => $account->interest_rate !== null ? (float) $account->interest_rate : null,
          'monthly_payment' => $account->monthly_payment !== null ? (float) $account->monthly_payment : null,
          'end_date' => $account->end_date?->toDateString(),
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

    $fiveWeekSavings = $this->fiveWeekSavingsBalances();
    $tithe = $this->titheBalance();

    $balances = collect($tithe ? [$tithe] : [])->concat(BudgetBalance::where('account_id', activeAccountId())
      ->where('is_five_week_savings', false)
      ->where('is_weekly_budget_tally', false)
      ->where('is_tithe', false)
      ->where('is_month_surplus', false)
      ->where('is_plan_only', false)
      ->orderBy('planned_budget_id')
      ->get()
      ->groupBy('planned_budget_id')
      ->map(fn ($entries) => $entries
        ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
        ->first())
      ->values())
      ->concat($fiveWeekSavings)
      ->concat($this->weeklyBudgetTallies())
      ->push($this->monthSurplusBalance())
      // Lines typed in on the Plan tab: last, under Month surplus/shortage.
      ->concat($this->planOnlyBalances())
      ->values();

    return $this->inDraggedOrder($balances);
  }

  // In the order the balances were dragged into on the Plan tab (each with
  // its order_key). Ones not placed yet (e.g. a budget item added since) stay
  // where the usual order puts them, after the one before them.
  private function inDraggedOrder($balances) {
    $balances->each(fn ($balance) => $balance->order_key = BudgetBalance::orderKey($balance));

    // Whether each has anything to show in its changes (none: no arrow),
    // and its latest changes, shown straight away when they're opened.
    $histories = BudgetBalance::with('user:id,name')->where('account_id', activeAccountId())->get()
      ->groupBy(fn ($entry) => BudgetBalance::orderKey($entry))
      ->map(fn ($entries) => \App\Support\BalanceHistory::of($entries));
    $balances->each(function ($balance) use ($histories) {
      $rows = $histories->get($balance->order_key, []);
      $balance->has_changes = \App\Support\BalanceHistory::rowsHaveChanges($rows);
      $balance->history_preview = array_slice($rows, 0, \App\Support\BalanceHistory::PREVIEW);
      foreach (\App\Support\BalanceHistory::recent($rows, 'Budget', (string) $balance->description, 'budget') as $change) {
        $this->recent[$change['key']] = $change;
      }
    });

    $order = Setting::where('account_id', activeAccountId())->value('balance_order');
    $order = is_string($order) ? json_decode($order, true) : $order;
    if (! $order) {
      return $balances;
    }
    $placeOf = array_flip($order);

    // Each one's place: its dragged place, or just after the one before it.
    $place = -1;
    return $balances
      ->map(function ($balance, $index) use ($placeOf, &$place) {
        $place = isset($placeOf[$balance->order_key]) ? $placeOf[$balance->order_key] : $place + 0.001;
        return [$place, $index, $balance];
      })
      ->sort(fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]])
      ->map(fn ($item) => $item[2])
      ->values();
  }

  // "Month surplus/shortage" (the latest entry; the first time, one at
  // nothing), after the other budget balances (only lines typed in below). Ticking an income received adds
  // its Remaining; unticking takes it off.
  private function monthSurplusBalance() {
    return BudgetBalance::latestOf(BudgetBalance::monthSurplus(activeAccountId())->get())
      ?? BudgetBalance::create([
        'is_month_surplus' => true,
        'description' => BudgetBalance::MONTH_SURPLUS_NAME,
        'account_id' => activeAccountId(),
      ])->fresh();
  }

  // The running tally of each weekly budget with weekly items (the latest
  // entry; the first time, one at nothing), at the bottom of the budget
  // balances. Ticking an income received adds the weekly budgets it pays.
  // Named for the weekly budget, e.g. "Weekly Budget".
  private function weeklyBudgetTallies() {
    $setting = Setting::where('account_id', activeAccountId())->first();

    $weeklyBudgets = collect([['id' => null, 'name' => $setting?->weekly_budget_name ?: WeeklyBudget::DEFAULT_NAME]])
      ->concat(WeeklyBudget::where('account_id', activeAccountId())->orderBy('id')->get()
        ->map(fn ($weeklyBudget) => ['id' => $weeklyBudget->id, 'name' => $weeklyBudget->displayName()]));

    // The weekly budgets that have items (null: the first one).
    $withItems = PlannedBudget::where('account_id', activeAccountId())
      ->whereHas('plannedBudgetDetails', fn ($query) => $query->where('frequency', 'weekly'))
      ->pluck('weekly_budget_id')
      ->map(fn ($id) => $id === null ? null : (int) $id)
      ->unique();

    return $weeklyBudgets
      ->filter(fn ($weeklyBudget) => $withItems->contains(fn ($id) => $id === $weeklyBudget['id']))
      ->map(function ($weeklyBudget) {
        $latest = BudgetBalance::latestOf(BudgetBalance::weeklyBudgetTally(activeAccountId(), $weeklyBudget['id'])->get())
          ?? BudgetBalance::create([
            'is_weekly_budget_tally' => true,
            'weekly_budget_id' => $weeklyBudget['id'],
            'description' => $weeklyBudget['name'],
            'account_id' => activeAccountId(),
          ])->fresh();

        // Its name now (it can be renamed).
        $latest->description = $weeklyBudget['name'];

        return $latest;
      })
      ->values();
  }

  // The lines typed straight into the Plan tab's Balances (the latest entry
  // of each), in the order they were added.
  private function planOnlyBalances() {
    return BudgetBalance::where('account_id', activeAccountId())
      ->where('is_plan_only', true)
      ->get()
      ->groupBy('plan_only_group')
      ->sortKeys()
      ->map(fn ($entries) => $entries
        ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
        ->first())
      ->values();
  }

  // The account's Tithe balance (the latest entry; the first time, one at
  // nothing), first in the Balances, while Tithe is ticked in its settings.
  // Unticked: not shown (its entries are kept for ticking it again).
  private function titheBalance() {
    if (! Setting::where('account_id', activeAccountId())->value('tithe')) {
      return null;
    }

    return BudgetBalance::where('account_id', activeAccountId())
      ->where('is_tithe', true)
      ->get()
      ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
      ->first()
      ?? BudgetBalance::create([
        'is_tithe' => true,
        'description' => 'Tithe',
        'account_id' => activeAccountId(),
      ])->fresh();
  }

  // The 5-Friday savings balance of each weekly budget that saves for
  // 5-Friday months (the latest entry; the first time, one at nothing), after
  // the budget items' balances. Named for the weekly budget's day, e.g.
  // "5-Friday", with its name too if there's more than one weekly budget.
  private function fiveWeekSavingsBalances() {
    $setting = Setting::where('account_id', activeAccountId())->first();
    $today = now()->toDateString();
    $settingNow = $setting?->settingChanges()
      ->where(fn ($query) => $query->whereNull('first_date_of_change')->orWhereDate('first_date_of_change', '<=', $today))
      ->orderByDesc('id')
      ->first()
      ?? $setting?->settingChanges()->orderByDesc('id')->first();

    $extras = WeeklyBudget::where('account_id', activeAccountId())->orderBy('id')->get();

    $savers = collect();
    if ($settingNow?->save_for_five_budget_months && $settingNow?->budget_day_of_week) {
      $savers->push(['id' => null, 'day' => $settingNow->budget_day_of_week, 'name' => $setting->weekly_budget_name ?: WeeklyBudget::DEFAULT_NAME]);
    }
    foreach ($extras as $weeklyBudget) {
      if ($weeklyBudget->save_for_five_budget_months) {
        $savers->push(['id' => $weeklyBudget->id, 'day' => $weeklyBudget->day_of_week, 'name' => $weeklyBudget->displayName()]);
      }
    }

    $severalWeeklyBudgets = $extras->isNotEmpty();

    return $savers->map(function ($saver) use ($severalWeeklyBudgets) {
      $entries = BudgetBalance::where('account_id', activeAccountId())
        ->where('is_five_week_savings', true)
        ->when($saver['id'], fn ($query, $id) => $query->where('weekly_budget_id', $id), fn ($query) => $query->whereNull('weekly_budget_id'))
        ->get();

      $latest = $entries
        ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
        ->first()
        ?? BudgetBalance::create([
          'is_five_week_savings' => true,
          'weekly_budget_id' => $saver['id'],
          'description' => WeeklyBudget::fiveWeekSavingsName($saver['day']),
          'account_id' => activeAccountId(),
        ])->fresh();

      // Its name now (the day can change).
      $latest->description = WeeklyBudget::fiveWeekSavingsName($saver['day'])
        . ($severalWeeklyBudgets ? " ({$saver['name']})" : '');

      return $latest;
    });
  }
}
