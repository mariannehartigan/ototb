<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Save for 5-Friday months" on an extra weekly budget (the first one
     * uses setting_changes.save_for_five_budget_months). On, like a new
     * account's first weekly budget.
     */
    public function up(): void
    {
        Schema::table('weekly_budgets', function (Blueprint $table) {
            $table->boolean('save_for_five_budget_months')->default(true)->after('account_taken_from');
        });
    }

    public function down(): void
    {
        Schema::table('weekly_budgets', fn (Blueprint $table) => $table->dropColumn('save_for_five_budget_months'));
    }
};
