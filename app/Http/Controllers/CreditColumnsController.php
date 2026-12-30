<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\UndoRecorder;
use Illuminate\Http\Request;

// The cog on the Current tab's Credit box: whether it shows the Minimum
// payment column (kept on the account's settings; the plan isn't worked out
// again).
class CreditColumnsController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'show_minimum_payment' => ['required', 'boolean'],
        ]);

        UndoRecorder::describe($validated['show_minimum_payment'] ? 'Showed the minimum payment' : 'Hid the minimum payment');

        Setting::where('account_id', activeAccountId())->first()
            ?->update(['show_minimum_payment' => $validated['show_minimum_payment']]);

        return back();
    }
}
