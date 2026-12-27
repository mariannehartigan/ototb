<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AccountBalance;
use App\Models\DebitCreditAccount;
use App\Models\Expense;
use App\Services\BudgetLinePaymentService;

class ExpenseController extends Controller
{
    public function store(Request $request)
    {
        //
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
