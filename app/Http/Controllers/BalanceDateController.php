<?php

namespace App\Http\Controllers;

use App\Models\AccountBalance;
use App\Models\BudgetBalance;
use App\Models\Receipt;
use App\Support\BalanceDates;
use App\Support\UndoRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// A change of a balance moved to another day, from the Plan tab's history of
// a budget balance ("budget") or an account ("account"). One made by
// reconciling an expense takes the rest of that expense with it: its other
// budgets, its account and the expense's own Date.
class BalanceDateController extends Controller
{
    public function update(Request $request, string $kind, int $entry)
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'date.before_or_equal' => 'The date cannot be after today.',
        ]);

        $model = match ($kind) {
            'budget' => BudgetBalance::class,
            'account' => AccountBalance::class,
            default => abort(404),
        };

        $balance = $model::where('account_id', activeAccountId())->findOrFail($entry);
        $receipt = $balance->receipt_id
            ? Receipt::where('account_id', activeAccountId())->find($balance->receipt_id)
            : null;

        UndoRecorder::describe($receipt ? 'Changed the date of a reconciled expense' : 'Changed the date of a balance change');
        // (Kept among its edits, shown when it's opened in Reconcile Expense.)
        $was = $balance->date ? \Illuminate\Support\Carbon::parse($balance->date)->toDateString() : null;
        \App\Models\BalanceChangeEdit::record($kind, $balance->id, 'date', $was, \Illuminate\Support\Carbon::parse($validated['date'])->toDateString());

        DB::transaction(function () use ($balance, $receipt, $validated) {
            if (! $receipt) {
                BalanceDates::move($balance, $validated['date']);
                return;
            }

            $receipt->update(['date' => $validated['date']]);
            $entries = BudgetBalance::where('receipt_id', $receipt->id)->get()
                ->concat(AccountBalance::where('receipt_id', $receipt->id)->get());
            foreach ($entries as $each) {
                BalanceDates::move($each, $validated['date']);
            }
        });

        return back();
    }
}
