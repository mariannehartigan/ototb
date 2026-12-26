<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\BudgetBalance;
use App\Models\Expense;
use App\Models\Income;

class IncomeController extends Controller
{
    public function store(Request $request)
    {
        //
    }

    public function update(Request $request, income $income)
    {
        abort_unless((int) $income->account_id === activeAccountId(), 403);

        DB::transaction(function () use ($request, $income) {
            $wasReceived = (bool) $income->received;

            $income->update($request->all());

            // Just received: the tithe on it is paid too, and goes into the
            // Tithe balance (the Plan tab's Balances).
            if (! $wasReceived && $income->received) {
                $this->payTithe($income);
            }
        });

        return back();
    }

    // Ticks the income's tithe paid and adds it to the Tithe balance (a new
    // entry dated today, like changing a balance by hand).
    private function payTithe(Income $income): void
    {
        $tithes = Expense::where('income_id', $income->id)
            ->where('automatically_generated_tithe', true)
            ->where('paid', false)
            ->get();

        $amount = round($tithes->sum(fn ($tithe) => (float) $tithe->amount), 2);
        if ($tithes->isEmpty()) {
            return;
        }

        Expense::whereIn('id', $tithes->pluck('id'))->update(['paid' => true]);

        if (! $amount) {
            return;
        }

        $latest = BudgetBalance::where('account_id', activeAccountId())
            ->where('is_tithe', true)
            ->get()
            ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
            ->first();

        BudgetBalance::create([
            'is_tithe' => true,
            'description' => 'Tithe',
            'amount' => round((float) ($latest?->amount ?? 0) + $amount, 2),
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
    }

    public function destroy(string $id)
    {
        //
    }
}
