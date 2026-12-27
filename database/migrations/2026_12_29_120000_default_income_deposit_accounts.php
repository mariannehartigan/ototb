<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The Income tab's new "Deposited To": each income without one gets its
// account's first bank (debit) account, and so do the plan's incomes from it
// not received yet, and their plan-made Tithes not paid with no account yet.
return new class extends Migration
{
    public function up(): void
    {
        $firstDebit = DB::table('debit_credit_accounts')
            ->where('type', 'debit')
            ->orderBy('id')
            ->get(['id', 'description', 'account_id'])
            ->unique('account_id')
            ->keyBy('account_id');

        foreach ($firstDebit as $accountId => $debit) {
            DB::table('planned_incomes')
                ->where('account_id', $accountId)
                ->whereNull('debit_credit_account_id')
                ->update(['debit_credit_account_id' => $debit->id]);

            DB::table('incomes')
                ->where('account_id', $accountId)
                ->where('received', false)
                ->whereNull('debit_credit_account_id')
                ->update(['debit_credit_account_id' => $debit->id]);
        }

        // Tithes not paid with no account: the account their income goes to.
        $tithes = DB::table('expenses')
            ->join('incomes', 'incomes.id', '=', 'expenses.income_id')
            ->join('debit_credit_accounts', 'debit_credit_accounts.id', '=', 'incomes.debit_credit_account_id')
            ->where('expenses.automatically_generated_tithe', true)
            ->where('expenses.paid', false)
            ->where(fn ($query) => $query->whereNull('expenses.account_taken_from')->orWhere('expenses.account_taken_from', ''))
            ->get(['expenses.id', 'debit_credit_accounts.description']);

        foreach ($tithes as $tithe) {
            DB::table('expenses')->where('id', $tithe->id)->update(['account_taken_from' => $tithe->description]);
        }
    }

    // (Nothing to put back: the accounts filled in are kept.)
    public function down(): void
    {
    }
};
