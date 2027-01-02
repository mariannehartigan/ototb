<?php

namespace App\Http\Controllers;

use App\Models\AccountBalance;
use App\Models\BalanceChangeEdit;
use App\Models\BudgetBalance;
use App\Support\BalanceDates;
use App\Support\BalanceHistory;
use App\Support\UndoRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// One change of a balance (a budget balance's, "budget", or a bank or
// credit account's, "account"), opened in Reconcile Expense from a Budget
// or Credit line's list (not a reconciled expense: that opens in the
// expense's form): what it is now and the edits made to it since (show),
// and edited there (update): its date, how much it changed, its
// description and who it was by. How much it changed: the balances after
// it follow, so the balance as it is now goes up or down by the difference.
class BalanceEditController extends Controller
{
    public function show(string $kind, int $entry)
    {
        $balance = $this->entry($kind, $entry);

        return response()->json([
            'entry' => $this->row($balance),
            'edits' => BalanceChangeEdit::where('account_id', activeAccountId())
                ->where('kind', $kind)->where('entry_id', $balance->id)
                ->with('user:id,name')->orderByDesc('id')->get()
                ->map(fn ($edit) => [
                    'field' => $edit->field,
                    'from' => $edit->from,
                    'to' => $edit->to,
                    'by' => $edit->user?->name ?? 'Unknown',
                    'at' => $edit->created_at?->toIso8601String(),
                ])->values(),
        ]);
    }

    public function update(Request $request, string $kind, int $entry)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date', 'before_or_equal:today'],
            'change' => ['nullable', 'numeric', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'by' => ['nullable', 'string', 'max:60'],
        ], [
            'date.before_or_equal' => 'The date cannot be after today.',
            'change.numeric' => 'The change must be a number.',
            'change.not_in' => 'The change cannot be 0.',
        ]);

        $balance = $this->entry($kind, $entry);
        // (A reconciled expense is changed in its own form.)
        abort_if((bool) $balance->receipt_id, 422, 'A reconciled expense is changed in its form.');
        $row = $this->row($balance);
        // (Where the balance started has no change, and stays on its day.)
        $first = $row['change'] === null;

        UndoRecorder::describe('Changed a balance change');

        DB::transaction(function () use ($request, $kind, $balance, $row, $first, $validated) {
            $note = trim((string) ($validated['note'] ?? ''));
            if (array_key_exists('note', $validated) && $note !== (string) ($balance->note ?? '')) {
                BalanceChangeEdit::record($kind, $balance->id, 'note', $balance->note, $note);
                $balance->update(['note' => $note === '' ? null : $note]);
            }

            $by = trim((string) ($validated['by'] ?? ''));
            if (array_key_exists('by', $validated) && $by !== '' && $by !== (string) $row['user']) {
                BalanceChangeEdit::record($kind, $balance->id, 'by', $row['user'], $by);
                // (The login it was made with: just that, as for any other.)
                $balance->update(['by_name' => $by === $balance->user?->name ? null : $by]);
            }

            if (! $first && isset($validated['change']) && round((float) $validated['change'], 2) !== round((float) $row['change'], 2)) {
                $change = round((float) $validated['change'], 2);
                BalanceChangeEdit::record($kind, $balance->id, 'change', self::money($row['change']), self::money($change));
                BalanceDates::rechange($balance, $change);
            }

            if (! $first && ! empty($validated['date']) && $validated['date'] !== $row['date']) {
                BalanceChangeEdit::record($kind, $balance->id, 'date', $row['date'], $validated['date']);
                BalanceDates::move($balance, $validated['date']);
            }
        });

        return back();
    }

    // The change asked for, on the account shown.
    private function entry(string $kind, int $entry): Model
    {
        $model = match ($kind) {
            'budget' => BudgetBalance::class,
            'account' => AccountBalance::class,
            default => abort(404),
        };

        return $model::where('account_id', activeAccountId())->findOrFail($entry);
    }

    // It as its balance's list shows it, with the balance before it.
    private function row(Model $balance): array
    {
        $entries = $balance instanceof BudgetBalance
            ? BudgetBalance::sameBalance($balance)->with('user:id,name')->get()
            : AccountBalance::where('debit_credit_account_id', $balance->debit_credit_account_id)->with('user:id,name')->get();
        $row = collect(BalanceHistory::of($entries))->firstWhere('id', $balance->id);

        return $row + ['previous' => $row['change'] === null ? null : round($row['amount'] - $row['change'], 2)];
    }

    // e.g. "+70.00", "-25.00".
    public static function money($amount): ?string
    {
        if ($amount === null) return null;
        return ($amount > 0 ? '+' : '') . number_format((float) $amount, 2, '.', '');
    }
}
