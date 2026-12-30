<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AccountBalance;
use App\Models\DebitCreditAccount;
use App\Models\Expense;
use App\Services\AddedExpenseService;
use App\Services\BudgetLinePaymentService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    // The Plan tab's "Add an expense": one expense on the plan only (not
    // on the Bills tab), from the income chosen: "best" (whatever works best,
    // see AddedExpenseService), "still_to_come" (Current pending bills: an
    // income already received) or an income not received yet that comes in
    // on or before the due date.
    public function store(Request $request, AddedExpenseService $added)
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'date' => ['required', 'date_format:Y-m-d'],
            'account_taken_from' => ['required', 'string', 'max:255'],
            'manual_or_automatic' => ['required', 'in:manual,automatic'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'income' => ['required', 'string'],
        ]);

        $date = $validated['date'];
        $amount = round((float) $validated['amount'], 2);

        $income = match ($validated['income']) {
            'best' => $added->bestIncome($date, $amount),
            'still_to_come' => $added->stillToComeIncome($date),
            default => $added->openIncomes($date)->firstWhere('id', (int) $validated['income']),
        };

        if (! $income) {
            throw ValidationException::withMessages([
                'income' => $validated['income'] === 'still_to_come'
                    ? 'No income has been received yet, so it can\'t go in Current pending bills.'
                    : 'That income can\'t pay it: pick one not received yet that comes in on or before the due date.',
            ]);
        }

        Expense::create([
            'description' => $validated['description'],
            'amount' => $amount,
            'date' => $date,
            'month_year' => Carbon::parse($date)->startOfMonth()->toDateString(),
            'account_taken_from' => $validated['account_taken_from'],
            'manual_or_automatic' => $validated['manual_or_automatic'],
            'notes' => $validated['notes'] ?? null,
            'paid' => false,
            'income_id' => $income->id,
            'added_by_hand' => true,
            'account_id' => activeAccountId(),
        ]);

        return back();
    }

    public function update(Request $request, expense $expense)
    {
        abort_unless((int) $expense->account_id === activeAccountId(), 403);

        DB::transaction(function () use ($request, $expense) {
            $wasPaid = (bool) $expense->paid;

            $expense->update($request->all());

            // A bill taken from a credit account: ticked paid, it's added to
            // that account's balance on the right (unticked: taken off again).
            // A budget line (Tithe, weekly budget, budget item): into (or out
            // of) its balance on the right.
            if ($wasPaid !== (bool) $expense->paid) {
                $this->changeCreditAccount($expense, paid: (bool) $expense->paid);
                app(BudgetLinePaymentService::class)->changed(collect([$expense]), (bool) $expense->paid);
            }
        });

        return back();
    }

    // A new entry (dated today) of the bill's credit account, the bill's
    // amount more (or less) than its latest.
    private function changeCreditAccount(Expense $expense, bool $paid): void
    {
        if (! $expense->planned_expense_id || ! $expense->account_taken_from) {
            return;
        }

        $account = DebitCreditAccount::with('balances')
            ->where('account_id', activeAccountId())
            ->where('type', 'credit')
            ->where('description', $expense->account_taken_from)
            ->first();

        $amount = round((float) $expense->amount, 2);
        if (! $account || ! $amount) {
            return;
        }

        AccountBalance::create([
            'debit_credit_account_id' => $account->id,
            'amount' => round((float) ($account->latestBalance()?->amount ?? 0) + ($paid ? $amount : -$amount), 2),
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
    }

    // Deletes one expense from the plan (the Plan tab: select it, then
    // Delete). The bill or budget it came from stays as it is.
    public function destroy(Expense $expense)
    {
        abort_unless((int) $expense->account_id === activeAccountId(), 403);

        $expense->delete();

        return back();
    }

    // The Plan tab's "Current pending bills" (Condensed), dragged into a
    // new order: each bill's place in it, top first. (Its own order: the
    // bills stay where they are under their incomes.)
    public function stillToComeOrder(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:1000'],
            'ids.*' => ['integer'],
        ]);

        \App\Support\UndoRecorder::describe('Moved a bill in Current pending bills');

        $expenses = Expense::where('account_id', activeAccountId())
            ->whereIn('id', $validated['ids'])
            ->get()
            ->keyBy('id');

        foreach (array_values($validated['ids']) as $place => $id) {
            $expenses->get($id)?->update(['still_to_come_position' => $place]);
        }

        return back();
    }

    public function reorder(Request $request) {
      \App\Support\UndoRecorder::describe('Moved an expense');
      // Saved one by one (not as a bulk update) so a bill moved to another
      // income shows in the Change Log. (Its position alone isn't logged.)
      foreach ($request->input('expenses') as $expenseData) {
        $expense = Expense::where('account_id', activeAccountId())->find($expenseData['id']);
        $expense?->update([
          'position' => $expenseData['position'],
          'income_id' => $expenseData['income_id']
          ]);
      }
      return back();
    }
}
