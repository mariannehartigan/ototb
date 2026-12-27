<?php

namespace App\Http\Controllers;

use App\Models\AccountBalance;
use App\Models\BudgetBalance;
use Illuminate\Http\Request;

// An explanation typed in (or changed) later on one change of a balance, in
// the Plan tab's history of a budget balance ("budget") or a credit
// account ("account").
class BalanceNoteController extends Controller
{
    public function update(Request $request, string $kind, int $entry)
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $model = match ($kind) {
            'budget' => BudgetBalance::class,
            'account' => AccountBalance::class,
            default => abort(404),
        };

        $balance = $model::where('account_id', activeAccountId())->findOrFail($entry);
        $note = trim((string) ($validated['note'] ?? ''));
        $balance->update(['note' => $note === '' ? null : $note]);

        return back();
    }
}
