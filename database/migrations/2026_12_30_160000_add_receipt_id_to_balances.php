<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The reconciled expense a balance entry came from, so changing the date
     * of one of them moves the rest (and the expense) too. Entries already
     * made are matched to their expense: made by it, within a few seconds of
     * it, in the same account.
     */
    public function up(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('receipt_id')->nullable()->after('source')
                    ->constrained('receipts')->nullOnDelete();
            });
        }

        foreach (DB::table('receipts')->orderBy('id')->get(['id', 'account_id', 'created_at']) as $receipt) {
            if (! $receipt->created_at) {
                continue;
            }
            $until = date('Y-m-d H:i:s', strtotime($receipt->created_at) + 5);
            foreach (['budget_balances', 'account_balances'] as $table) {
                DB::table($table)
                    ->whereNull('receipt_id')
                    ->where('account_id', $receipt->account_id)
                    ->whereIn('source', ['Reconciled expense', 'Added Receipt'])
                    ->whereBetween('created_at', [$receipt->created_at, $until])
                    ->update(['receipt_id' => $receipt->id]);
            }
        }
    }

    public function down(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropConstrainedForeignId('receipt_id');
            });
        }
    }
};
