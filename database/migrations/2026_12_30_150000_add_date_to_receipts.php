<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The day of a reconciled expense (Reconcile Expense's Date; today unless
     * changed).
     */
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->date('date')->nullable()->after('account_id');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn('date');
        });
    }
};
