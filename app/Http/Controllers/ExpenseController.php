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
        $expense->update($request->all());
        return back();
    }

    public function destroy(string $id)
    {
        //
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
