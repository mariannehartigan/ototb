<?php

namespace Database\Seeders;

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\ReceiptController;
use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;
use App\Models\Expense;
use App\Models\Income;
use App\Models\PlannedBudget;
use App\Models\PlannedBudgetDetail;
use App\Models\PlannedExpense;
use App\Models\PlannedExpenseDetail;
use App\Models\PlannedIncome;
use App\Models\Setting;
use App\Models\PlannedIncomeDetail;
use App\Models\User;
use App\Support\BalanceSources;
use App\Support\UndoRecorder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// A made-up family with about three years of history: the "Sample family"
// account, kept by the login Alex Sample (sign in as sample@example.com,
// password "password"; the first user,
// if there is one, can switch to it too).
//
// It sets up incomes, bills, budgets and bank and credit card accounts three
// years back, then goes through every day from then to today the way a
// person would: opening the app (so each month's plan is made and the weekly
// budgets are applied), ticking each pay received and each bill paid on its
// day, typing in the bank balance after deposits and bills, paying the credit
// cards off each month, and reconciling store receipts (groceries, gas,
// eating out, ...). It all goes through the app's own code, so the balances,
// their histories and the Change Log agree with each other.
//
// The same every time (fixed random numbers), and dated from today: run it
// again on a fresh database later and the three years move along with it.
//
//   php artisan db:seed --class=SampleFamilySeeder
//
// (Run on its own, it only adds the account: nothing else is touched. Already
// there: it does nothing.)
class SampleFamilySeeder extends Seeder
{
    private const EMAIL = 'sample@example.com';
    private const MONTHS_BACK = 36;

    private User $user;
    private array $accounts = [];   // description => DebitCreditAccount id
    private array $budgetKeys = []; // budget description => its balance's key

    public function run(): void
    {
        if (User::where('email', self::EMAIL)->exists()) {
            $this->command?->info('The Sample family is already there: nothing done.');
            return;
        }

        mt_srand(2026);

        $today = Carbon::today();
        $start = $today->copy()->subMonths(self::MONTHS_BACK)->startOfMonth();

        // db:seed lets every column be filled in; the app's own code counts on
        // only the models' fillable ones being saved (e.g. a pay's frequency
        // isn't a column of incomes), so as in the app, they're guarded.
        $wasUnguarded = Model::isUnguarded();
        Model::reguard();

        try {
            // All or nothing: stopped partway, nothing is left half made.
            DB::transaction(function () use ($start, $today) {
                Carbon::setTestNow($start->copy()->setTime(8, 0));
                $this->setUp($start);

                for ($day = $start->copy(); $day->lte($today); $day->addDay()) {
                    Carbon::setTestNow($day->copy()->setTime(9, 0));
                    $this->liveThrough($day->copy());
                }
            });
        } finally {
            Carbon::setTestNow();
            Auth::logout();
            if ($wasUnguarded) {
                Model::unguard();
            }
        }

        $this->command?->info('Sample family: ' . $start->toFormattedDateString() . ' to today. Sign in as ' . self::EMAIL . ' / password.');
    }

    // ------------------------------------------------------------------
    // Setting up (three years back)
    // ------------------------------------------------------------------

    private function setUp(Carbon $start): void
    {
        // (The login's name is a person's, Alex, one of the family; the
        // account it keeps the family's money in is "Sample family".)
        $this->user = User::factory()->create(['name' => 'Alex Sample', 'email' => self::EMAIL]);
        Auth::setUser($this->user);

        // Tithe on, weekly budget on Fridays, saving for 5-Friday months.
        $account = createAccountFor($this->user, 'Sample family');

        // The first user (if there is one) can look at it and change it too.
        $first = User::where('id', '!=', $this->user->id)->orderBy('id')->first();
        if ($first) {
            $account->users()->attach($first->id, ['readonly' => false]);
        }

        $this->fresh();
        $accountId = activeAccountId();

        // Bank and credit card accounts, with their balances on the first day.
        foreach ([
            ['Chequing',       'debit',  2486.37],
            ['Joint Chequing', 'debit',  1850.00],
            ['Savings',        'debit',  6150.00],
            ['Visa',       'credit',  642.18],
            ['Mastercard', 'credit',  118.45],
        ] as [$description, $type, $amount]) {
            $debitCredit = DebitCreditAccount::create([
                'description' => $description,
                'type' => $type,
                'account_id' => $accountId,
            ]);
            $debitCredit->balances()->create([
                'amount' => $amount,
                'date' => $start->toDateString(),
                'source' => '',
                'account_id' => $accountId,
            ]);
            $this->accounts[$description] = $debitCredit->id;
        }

        // Incomes: Alex's and the child benefit into Chequing, Jordan's into
        // Joint Chequing. Alex is paid every second Friday.
        $firstFriday = $start->copy()->next(Carbon::FRIDAY);
        foreach ([
            // description, amount, frequency, day of month (monthly) or first pay date (biweekly), tithe, deposited to
            ['Pay - Alex',    2184.62, 'biweekly', $firstFriday->toDateString(), true,  'Chequing'],
            ['Pay - Jordan',  1641.75, 'monthly',  15,                          true,  'Joint Chequing'],
            ['Pay - Jordan',  1641.75, 'monthly',  30,                          true,  'Joint Chequing'],
            ['Child benefit',  512.33, 'monthly',  20,                          false, 'Chequing'],
        ] as [$description, $amount, $frequency, $when, $tithe, $depositedTo]) {
            $plannedIncome = PlannedIncome::create([
                'description' => $description,
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addYears(5)->toDateString(),
                'debit_credit_account_id' => $this->accounts[$depositedTo],
                'account_id' => $accountId,
            ]);
            PlannedIncomeDetail::create([
                'planned_income_id' => $plannedIncome->id,
                'amount' => $amount,
                'frequency' => $frequency,
                'day_deposited_for_monthly' => $frequency === 'monthly' ? $when : null,
                'deposit_date_for_biweekly_quarterly_yearly_onetime' => $frequency === 'biweekly' ? $when : null,
                'effective_date' => $start->toDateString(),
                'tithe' => $tithe,
            ]);
        }

        // Bills, all monthly: about half from Chequing and half from Joint
        // Chequing (the ones on Visa stay on Visa).
        foreach ([
            // description, amount, day due, account taken from, manual or automatic
            ['Mortgage',        1785.62,  1, 'Chequing',       'automatic'],
            ['Car insurance',    212.35,  5, 'Joint Chequing', 'automatic'],
            ['House insurance',  104.18,  8, 'Chequing',       'automatic'],
            ['Gas heating',       96.40, 10, 'Joint Chequing', 'automatic'],
            ['Internet',          89.27, 12, 'Visa',           'automatic'],
            ['Netflix',           20.33, 14, 'Visa',           'automatic'],
            ['Hydro',            142.80, 18, 'Joint Chequing', 'manual'],
            ['Phones',           118.64, 22, 'Visa',           'automatic'],
            ['Water',             68.00, 25, 'Joint Chequing', 'automatic'],
            ['Property tax',     312.50, 28, 'Chequing',       'automatic'],
        ] as [$description, $amount, $day, $from, $manualOrAutomatic]) {
            $plannedExpense = PlannedExpense::create([
                'description' => $description,
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addYears(5)->toDateString(),
                'tithe' => false,
                'account_id' => $accountId,
            ] + ($description === 'Mortgage' ? [
                // On the Mortgage tab: what was owed on the first day.
                'is_mortgage' => true,
                'amount_owing' => 318450.00,
                'interest_rate' => 4.79,
                'amortization_years' => 25,
            ] : []));
            PlannedExpenseDetail::create([
                'planned_expense_id' => $plannedExpense->id,
                'frequency' => 'monthly',
                'amount' => $amount,
                'manual_or_automatic' => $manualOrAutomatic,
                'day_due_for_monthly' => $day,
                'account_taken_from' => $from,
                'effective_date' => $start->toDateString(),
            ]);
        }

        // Budgets: weekly ones on Friday, monthly ones on the last day.
        // (Each starts with what was in it.) About half from each chequing
        // account: the weekly budget (its items) and Vacation from Chequing,
        // the other monthly ones from Joint Chequing.
        Setting::where('account_id', $accountId)->update(['weekly_budget_account' => 'Chequing']);
        foreach ([
            // description, frequency, amount, balance on the first day, account taken from (monthly ones)
            ['Groceries',       'weekly',  225, 41.12,  null],
            ['Gas',             'weekly',   70, 18.40,  null],
            ['Eating out',      'weekly',   45, 12.75,  null],
            ['Kids',            'weekly',   35, 22.10,  null],
            ['Clothes',         'monthly', 110, 135.60, 'Joint Chequing'],
            ['Household',       'monthly',  80, 47.25,  'Joint Chequing'],
            ['Gifts',           'monthly',  60, 95.00,  'Joint Chequing'],
            ['Haircuts',        'monthly',  45, 20.00,  'Joint Chequing'],
            ['Car maintenance', 'monthly',  75, 310.00, 'Joint Chequing'],
            ['Vacation',        'monthly',  50, 850.00, 'Chequing'],
        ] as [$description, $frequency, $amount, $balance, $from]) {
            $plannedBudget = PlannedBudget::create([
                'description' => $description,
                'tithe' => false,
                'account_id' => $accountId,
            ]);
            PlannedBudgetDetail::create([
                'planned_budget_id' => $plannedBudget->id,
                'amount' => $amount,
                'frequency' => $frequency,
                'day_of_week_for_weekly' => $frequency === 'weekly' ? 'Friday' : null,
                'day_for_monthly' => $frequency === 'monthly' ? 31 : null,
                'account_taken_from' => $from,
                // (From the first day: the table's own default is the day it
                // was made.)
                'first_date_of_change' => $start->toDateString(),
            ]);
            BudgetBalance::where('planned_budget_id', $plannedBudget->id)
                ->update(['amount' => $balance, 'date' => $start->toDateString()]);
        }
    }

    // ------------------------------------------------------------------
    // One day
    // ------------------------------------------------------------------

    private function liveThrough(Carbon $day): void
    {
        // Opening the app: this month's and next month's plans, the weekly
        // budgets applied on budget days, ... (Only the days it does
        // something: the first day, the 1st of each month, budget day
        // (Friday) and pay days. Three years of every day takes a long time.)
        $payDay = Income::where('account_id', activeAccountId())
            ->whereDate('date', $day->toDateString())
            ->exists();
        if (! $this->budgetKeys || $day->day === 1 || $day->isFriday() || $payDay) {
            $this->visit();
        }

        // Each January: a 3% raise on each pay.
        if ($day->month === 1 && $day->day === 1) {
            $this->giveRaises($day);
        }

        $this->payCreditCards($day);
        $this->receivePays($day);
        $this->payBills($day);
        $this->moveToSavings($day);
        $this->shop($day);
    }

    // A new amount for each pay from today (as on the Income tab: a change
    // with today as its effective date), then the plans already made
    // (this month's and next month's) made again with it.
    private function giveRaises(Carbon $day): void
    {
        $plannedIncomes = PlannedIncome::with('plannedIncomeDetails')
            ->where('account_id', activeAccountId())
            ->get();

        foreach ($plannedIncomes as $plannedIncome) {
            $latest = $plannedIncome->plannedIncomeDetails->sortByDesc('effective_date')->first();
            if (! $latest) {
                continue;
            }
            $raised = $latest->replicate();
            $raised->amount = round((float) $latest->amount * 1.03, 2);
            $raised->effective_date = $day->toDateString();
            $raised->save();
        }

        $this->fresh();
        app(\App\Services\MakePlanService::class)->rerunPlans();
    }

    private function receivePays(Carbon $day): void
    {
        $incomes = Income::where('account_id', activeAccountId())
            ->where('received', false)
            ->whereDate('date', $day->toDateString())
            ->orderBy('id')
            ->get();

        foreach ($incomes as $income) {
            $this->act(fn () => app(IncomeController::class)->update($this->request(['received' => true]), $income));
            // (The bank account it was deposited to.)
            $depositedTo = array_search($income->plannedIncome?->debit_credit_account_id, $this->accounts, true) ?: 'Chequing';
            $this->typeBalance($depositedTo, (float) $income->amount, $income->description);
        }
    }

    // Each bill due today ticked paid (Hydro and gas heating come in a bit
    // different each month). One from the bank: the bank balance typed in
    // after. (One on a credit card goes onto it by itself.)
    private function payBills(Carbon $day): void
    {
        $bills = Expense::where('account_id', activeAccountId())
            ->whereNotNull('planned_expense_id')
            ->where('paid', false)
            ->whereDate('date', $day->toDateString())
            ->orderBy('id')
            ->get();

        foreach ($bills as $bill) {
            $changes = ['paid' => true];
            if (in_array($bill->description, ['Hydro', 'Gas heating'], true) && ! $bill->split_group) {
                $changes['amount'] = round((float) $bill->amount * mt_rand(82, 121) / 100, 2);
            }

            $this->act(fn () => app(ExpenseController::class)->update($this->request($changes), $bill));

            $bill->refresh();
            if (($this->accountOf($bill->account_taken_from)?->type) === 'debit') {
                $this->typeBalance($bill->account_taken_from, -(float) $bill->amount, $bill->description);
            }
        }
    }

    // Visa paid off on the 3rd, Mastercard on the 7th, from Chequing.
    private function payCreditCards(Carbon $day): void
    {
        foreach (['Visa' => 3, 'Mastercard' => 7] as $card => $payDay) {
            if ($day->day !== $payDay) {
                continue;
            }
            $owing = (float) ($this->accountOf($card)->latestBalance()?->amount ?? 0);
            if ($owing <= 0) {
                continue;
            }
            $this->typeBalance($card, -$owing, 'Paid off');
            $this->typeBalance('Chequing', -$owing, $card . ' payment');
        }
    }

    private function moveToSavings(Carbon $day): void
    {
        if ($day->day !== 16) {
            return;
        }
        // Whatever is over about $3,000 in Chequing and $2,000 in Joint
        // Chequing (in hundreds).
        foreach (['Chequing' => 3000, 'Joint Chequing' => 2000] as $from => $keep) {
            $over = floor(((float) $this->accountOf($from)->latestBalance()?->amount - $keep) / 100) * 100;
            if ($over <= 0) {
                continue;
            }
            $this->typeBalance($from, -$over, 'To Savings');
            $this->typeBalance('Savings', $over, 'From ' . $from);
        }
    }

    // The receipts of the day, reconciled.
    private function shop(Carbon $day): void
    {
        $weekday = $day->dayOfWeek; // 0 Sunday ... 6 Saturday

        // The big grocery shop on Saturday, a top-up on Tuesday.
        if ($weekday === Carbon::SATURDAY) {
            if (mt_rand(1, 3) === 1) {
                // Walmart: groceries, and some things for the house and the kids.
                $this->receipt($this->pick(['Walmart']), $this->pick(['Visa', 'Visa', 'Mastercard']), [
                    ['Groceries', null,         [[$this->money(80, 140), 0], [$this->money(4, 15), 13]]],
                    ['Household', 'Cleaning',   [[$this->money(8, 25), 13]]],
                    ['Kids',      'School',     [[$this->money(6, 22), 13]]],
                ]);
            } else {
                $this->receipt($this->pick(['Costco', 'Real Canadian Superstore', 'No Frills', 'FreshCo']), $this->pick(['Visa', 'Visa', 'Chequing']), [
                    ['Groceries', null, [[$this->money(125, 180), 0], [$this->money(5, 18), 13]]],
                ]);
            }
        }
        if ($weekday === Carbon::TUESDAY) {
            $this->receipt($this->pick(['No Frills', 'FreshCo', 'Metro']), $this->pick(['Visa', 'Chequing']), [
                ['Groceries', null, [[$this->money(45, 85), 0]]],
            ]);
        }

        // Gas about once a week.
        if ($weekday === Carbon::MONDAY || ($weekday === Carbon::THURSDAY && mt_rand(1, 3) === 1)) {
            $this->receipt($this->pick(['Petro-Canada', 'Esso', 'Shell', 'Costco Gas']), 'Mastercard', [
                ['Gas', null, [[$this->money(36, 54), 13]]],
            ]);
        }

        // Eating out on some Fridays and Sundays.
        if (in_array($weekday, [Carbon::FRIDAY, Carbon::SUNDAY], true) && mt_rand(1, 2) === 1) {
            $this->receipt($this->pick(['Tim Hortons', 'Boston Pizza', 'Swiss Chalet', 'Pizza Pizza', 'A&W']), $this->pick(['Visa', 'Chequing', 'Joint Chequing']), [
                ['Eating out', null, [[$this->money(18, 60), 13]]],
            ]);
        }

        // The Sunday offering, from the tithe.
        if ($weekday === Carbon::SUNDAY) {
            $this->receipt('St. Andrew\'s Church', 'Chequing', [
                ['tithe', 'Offering', [[$this->money(170, 240, 10), 0]]],
            ]);
        }

        // The kids: now and then.
        if ($weekday === Carbon::WEDNESDAY) {
            $this->receipt($this->pick(['Dollarama', 'Indigo', 'Sport Chek']), 'Visa', [
                ['Kids', $this->pick([null, 'Birthday party', 'Soccer', 'Books']), [[$this->money(14, 42), 13]]],
            ]);
        }

        // Once or twice a month.
        if ($day->day === 9 || $day->day === 23) {
            $this->receipt($this->pick(['Canadian Tire', 'Home Depot', 'Dollarama']), $this->pick(['Visa', 'Mastercard', 'Joint Chequing']), [
                ['Household', null, [[$this->money(12, 36), 13]]],
            ]);
        }
        if ($day->day === 12 || ($day->day === 27 && mt_rand(1, 2) === 1)) {
            $this->receipt($this->pick(['Old Navy', 'Winners', 'Mark\'s']), 'Visa', [
                ['Clothes', null, [[$this->money(25, 95), 13]]],
            ]);
        }
        if ($day->day === 6) {
            $this->receipt('Great Clips', 'Joint Chequing', [
                ['Haircuts', null, [[$this->money(33, 39), 13]]],
            ]);
        }
        if ($day->day === 19) {
            $this->receipt($this->pick(['Indigo', 'Winners', 'Walmart']), 'Visa', [
                ['Gifts', 'Birthday', [[$this->money(25, 60), 13]]],
            ]);
        }

        // Christmas.
        if ($day->month === 12 && $day->day === 15) {
            $this->receipt($this->pick(['Walmart', 'Indigo', 'Costco']), 'Visa', [
                ['Gifts', 'Christmas', [[$this->money(120, 180), 13]]],
            ]);
        }

        // The car: an oil change every second month, the tires changed in
        // spring and fall, and the brakes once a year.
        if ($day->day === 14 && $day->month % 2 === 1) {
            $this->receipt('Canadian Tire', 'Mastercard', [
                ['Car maintenance', 'Oil change', [[89.99, 13]]],
            ]);
        }
        if ($day->day === 20 && in_array($day->month, [4, 11], true)) {
            $this->receipt('Canadian Tire', 'Mastercard', [
                ['Car maintenance', 'Tire change', [[60.00, 13]]],
            ]);
        }
        if ($day->day === 22 && $day->month === 9) {
            $this->receipt('Midas', 'Mastercard', [
                ['Car maintenance', 'Brakes', [[$this->money(180, 260), 13]]],
            ]);
        }

        // A weekend away every summer.
        if ($day->month === 7 && $day->day === 14) {
            $this->receipt('Blue Mountain Resort', 'Visa', [
                ['Vacation',   'Two nights', [[389.00, 13]]],
                ['Eating out', 'Dinner',     [[64.50, 13]]],
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Doing things the way the app does them
    // ------------------------------------------------------------------

    // Opening the app (the Home page's data).
    private function visit(): void
    {
        $this->fresh();
        $pageProps = new \ReflectionMethod(HomeController::class, 'pageProps');
        $props = $pageProps->invoke(app(HomeController::class));

        // Each budget's key (as Reconcile Expense's Applied to sends it).
        foreach ($props['budgetBalances'] ?? [] as $balance) {
            $this->budgetKeys[data_get($balance, 'description')] ??= data_get($balance, 'order_key');
        }
    }

    // A receipt reconciled on Reconcile Expense, dated today.
    // $lines: [budget description (or a key, e.g. "tithe"), description, [[amount, tax rate], ...]]
    private function receipt(string $store, string $from, array $lines): void
    {
        $sent = [];
        $total = 0;
        foreach ($lines as [$budget, $description, $amounts]) {
            $lineTotal = 0;
            foreach ($amounts as [$amount, $rate]) {
                $lineTotal += $amount * (1 + $rate / 100);
            }
            $total += round($lineTotal, 2);
            $sent[] = [
                'budget' => $this->budgetKeys[$budget] ?? $budget,
                'description' => $description,
                'amounts' => array_map(fn ($a) => ['amount' => $a[0], 'sales_tax_rate' => $a[1]], $amounts),
            ];
        }

        $this->act(fn () => app(ReceiptController::class)->store($this->request([
            'date' => Carbon::today()->toDateString(),
            'receipt_total' => round($total, 2),
            'store' => $store,
            'from_account' => $this->accounts[$from],
            'lines' => $sent,
        ])));
    }

    // A balance typed in (the bank's, after a deposit, a bill, ...).
    private function typeBalance(string $description, float $change, ?string $note): void
    {
        $account = $this->accountOf($description);
        $latest = (float) ($account->latestBalance()?->amount ?? 0);

        $this->act(fn () => app(AccountController::class)->update($this->request([
            'amount' => round($latest + $change, 2),
            'note' => $note,
        ]), $account));
    }

    // One save, as the RecordUndo middleware does it: the balance entries it
    // makes get what it did as their reason (e.g. "Ticked Pay - Alex
    // received"). Nothing is kept for Undo.
    private function act(callable $save): void
    {
        UndoRecorder::start();
        BalanceSources::forget();
        $save();
        BalanceSources::fill(UndoRecorder::currentLabel());
        UndoRecorder::finish($this->user->id, null);
    }

    // A request from the signed-in user, sending $data.
    private function request(array $data): Request
    {
        $request = Request::create('/', 'POST', $data);
        $request->setLaravelSession(app('session')->driver());
        $request->setUserResolver(fn () => $this->user);
        app()->instance('request', $request);

        return $request;
    }

    // A new request (so the active account is looked up again).
    private function fresh(): void
    {
        $this->request([]);
    }

    private function accountOf(?string $description): ?DebitCreditAccount
    {
        $id = $this->accounts[$description ?? ''] ?? null;

        return $id ? DebitCreditAccount::find($id) : null;
    }

    private function pick(array $from): mixed
    {
        return $from[mt_rand(0, count($from) - 1)];
    }

    // Some dollars and cents between $min and $max (or whole $step dollars).
    private function money(float $min, float $max, int $step = 0): float
    {
        if ($step) {
            return (float) (mt_rand((int) ($min / $step), (int) ($max / $step)) * $step);
        }

        return round(mt_rand((int) ($min * 100), (int) ($max * 100)) / 100, 2);
    }
}
