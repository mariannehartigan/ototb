<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Budget and account balance changes made before who made them was kept
// (user_id, see HasBalanceHistory): the person from the Change Log, where
// its entry for the same budget or account was saved within 2 seconds of
// it. Only where that's one person; the rest stay blank.
return new class extends Migration
{
    public function up(): void
    {
        $budget = DB::select("
            SELECT bb.id, MIN(cl.user_id) AS user_id
            FROM budget_balances bb
            LEFT JOIN planned_budgets pb ON pb.id = bb.planned_budget_id
            JOIN change_logs cl ON cl.account_id = bb.account_id AND cl.section = 'Budget' AND cl.user_id IS NOT NULL
                AND cl.item = COALESCE(pb.description, bb.description)
                AND cl.created_at BETWEEN bb.created_at - INTERVAL 2 SECOND AND bb.created_at + INTERVAL 2 SECOND
            WHERE bb.user_id IS NULL
            GROUP BY bb.id
            HAVING COUNT(DISTINCT cl.user_id) = 1");

        foreach ($budget as $row) {
            DB::table('budget_balances')->where('id', $row->id)->whereNull('user_id')->update(['user_id' => $row->user_id]);
        }

        $account = DB::select("
            SELECT ab.id, MIN(cl.user_id) AS user_id
            FROM account_balances ab
            JOIN debit_credit_accounts dca ON dca.id = ab.debit_credit_account_id
            JOIN change_logs cl ON cl.account_id = ab.account_id AND cl.section = 'Accounts' AND cl.user_id IS NOT NULL
                AND cl.item = dca.description
                AND cl.created_at BETWEEN ab.created_at - INTERVAL 2 SECOND AND ab.created_at + INTERVAL 2 SECOND
            WHERE ab.user_id IS NULL
            GROUP BY ab.id
            HAVING COUNT(DISTINCT cl.user_id) = 1");

        foreach ($account as $row) {
            DB::table('account_balances')->where('id', $row->id)->whereNull('user_id')->update(['user_id' => $row->user_id]);
        }
    }

    // (Who made them isn't taken away again.)
    public function down(): void
    {
    }
};
