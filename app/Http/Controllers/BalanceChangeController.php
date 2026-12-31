<?php

namespace App\Http\Controllers;

use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;
use App\Support\BalanceDates;
use App\Support\UndoRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// A change typed into the line at the top of a balance's history on the Plan
// tab (a budget balance's, "budget", or a credit account's, "account"): how
// much it went up or down, on what day (today, or one before), why (not
// needed) and who ("By": the person signed in, unless another name is
// typed). The balances after that day follow, so the balance as it is now
// changes by the amount.
class BalanceChangeController extends Controller
{
    public function store(Request $request, string $kind, int $id)
    {
        $validated = $request->validate([
            'change' => ['required', 'numeric', 'not_in:0'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'by' => ['nullable', 'string', 'max:60'],
            // A budget's expense: the bank or credit account it was paid
            // from (not needed).
            'from_account' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('debit_credit_accounts', 'id')->where('account_id', activeAccountId())],
        ], [
            'change.required' => 'Enter how much it changed.',
            'change.numeric' => 'The change must be a number.',
            'change.not_in' => 'The change cannot be 0.',
            'date.before_or_equal' => 'The date cannot be after today.',
        ]);

        $note = trim((string) ($validated['note'] ?? '')) ?: null;
        $by = trim((string) ($validated['by'] ?? ''));
        // (Their own name: just who's signed in, as for any other change.)
        $byName = $by === '' || $by === $request->user()->name ? null : $by;
        $change = round((float) $validated['change'], 2);
        $today = now()->toDateString();

        DB::transaction(function () use ($kind, $id, $note, $byName, $change, $today, $validated) {
            if ($kind === 'budget') {
                $given = BudgetBalance::where('account_id', activeAccountId())->findOrFail($id);
                $latest = BudgetBalance::sameBalance($given)->get()
                    ->sortByDesc(fn ($each) => sprintf('%s|%012d', $each->date ? Carbon::parse($each->date)->toDateString() : '0000-00-00', $each->id))
                    ->first();
                UndoRecorder::describe('Added a change to ' . $latest->description);
                $entry = BudgetBalance::create([
                    'planned_budget_id' => $latest->planned_budget_id,
                    'is_five_week_savings' => $latest->is_five_week_savings,
                    'is_weekly_budget_tally' => $latest->is_weekly_budget_tally,
                    'weekly_budget_id' => $latest->weekly_budget_id,
                    'is_tithe' => $latest->is_tithe,
                    'is_month_surplus' => $latest->is_month_surplus,
                    'is_plan_only' => $latest->is_plan_only,
                    'plan_only_group' => $latest->plan_only_group,
                    'description' => $latest->description,
                    'amount' => round((float) $latest->amount + $change, 2),
                    'date' => $today,
                    'note' => $note,
                    'source' => '',
                    'by_name' => $byName,
                    'account_id' => activeAccountId(),
                ]);

                // Paid from an account (an expense: down): it comes off a
                // bank account, or onto what's owing on a credit account, on
                // the same day, with the same description (or the budget's
                // name) and By.
                if (! empty($validated['from_account']) && $change < 0) {
                    $from = DebitCreditAccount::where('account_id', activeAccountId())->findOrFail($validated['from_account']);
                    $paid = $from->balances()->create([
                        'amount' => round((float) ($from->latestBalance()?->amount ?? 0) + ($from->type === 'credit' ? -$change : $change), 2),
                        'date' => $today,
                        'note' => $note ?? $latest->description,
                        'source' => '',
                        'by_name' => $byName,
                        'account_id' => activeAccountId(),
                    ]);
                    if ($validated['date'] !== $today) {
                        BalanceDates::move($paid, $validated['date']);
                    }
                }
            } else {
                $account = DebitCreditAccount::where('account_id', activeAccountId())->findOrFail($id);
                $latest = $account->latestBalance();
                UndoRecorder::describe('Added a change to ' . $account->description);
                $entry = $account->balances()->create([
                    'amount' => round((float) ($latest?->amount ?? 0) + $change, 2),
                    'date' => $today,
                    'note' => $note,
                    'source' => '',
                    'by_name' => $byName,
                    'account_id' => activeAccountId(),
                ]);
            }

            // On an earlier day: put there, the balances since then following.
            if ($validated['date'] !== $today) {
                BalanceDates::move($entry, $validated['date']);
            }
        });

        return back();
    }
}
