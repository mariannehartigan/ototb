<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Expense;

class ExpenseController extends Controller
{
    public function store(Request $request)
    {
        //
    }

    public function update(Request $request, expense $expense)
    {
        abort_unless((int) $expense->account_id === activeAccountId(), 403);

        $expense->update($request->all());
        return back();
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
