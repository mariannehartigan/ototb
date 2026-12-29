<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Where the person left the Plan tab on an account: Expanded or Condensed,
// whether it switched to Expanded by itself (and when, to switch back), and
// the row at the top (see planView.js). Kept for each person and account,
// read-only accounts too (it changes nothing in the account).
class PlanViewController extends Controller
{
    public function show(int $account)
    {
        $row = $this->row($account)->first();
        abort_unless($row, 404);

        return response()->json(['planView' => $row->plan_view ? json_decode($row->plan_view, true) : null]);
    }

    public function update(Request $request, int $account)
    {
        abort_unless($this->row($account)->exists(), 404);

        $data = $request->validate([
            'condensed' => ['required', 'boolean'],
            'auto' => ['nullable', 'array'],
            'auto.at' => ['required_with:auto', 'integer'],
            'auto.lastActive' => ['required_with:auto', 'integer'],
            'top' => ['nullable', 'array'],
            'top.anchor' => ['required_with:top', 'string', 'max:40'],
            'top.fraction' => ['required_with:top', 'numeric', 'between:-1000,1000'],
        ]);

        $planView = [
            'condensed' => (bool) $data['condensed'],
            'auto' => isset($data['auto']) ? ['at' => (int) $data['auto']['at'], 'lastActive' => (int) $data['auto']['lastActive']] : null,
            'top' => isset($data['top']) ? ['anchor' => $data['top']['anchor'], 'fraction' => (float) $data['top']['fraction']] : null,
        ];
        $this->row($account)->update(['plan_view' => json_encode($planView)]);

        return response()->noContent();
    }

    // This person's link to the account (none: not theirs).
    private function row(int $account)
    {
        return DB::table('account_user')->where('user_id', Auth::id())->where('account_id', $account);
    }
}
