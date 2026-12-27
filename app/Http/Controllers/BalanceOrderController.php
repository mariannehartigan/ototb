<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\UndoRecorder;
use Illuminate\Http\Request;

// The Plan tab's budget balances dragged into a new order: kept on the
// account's settings (each balance's key, see BudgetBalance::orderKey).
class BalanceOrderController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'keys' => ['required', 'array', 'max:500'],
            'keys.*' => ['string', 'max:60'],
        ]);

        UndoRecorder::describe('Moved a budget balance');

        Setting::where('account_id', activeAccountId())->first()
            ?->update(['balance_order' => array_values(array_unique($validated['keys']))]);

        return back();
    }
}
