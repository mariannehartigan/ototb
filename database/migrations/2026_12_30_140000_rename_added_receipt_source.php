<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Balances changed by Reconcile Expense now say "Reconciled expense", not
// "Added Receipt": the ones already made too.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            DB::table($table)->where('source', 'Added Receipt')->update(['source' => 'Reconciled expense']);
        }
    }

    public function down(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            DB::table($table)->where('source', 'Reconciled expense')->update(['source' => 'Added Receipt']);
        }
    }
};
