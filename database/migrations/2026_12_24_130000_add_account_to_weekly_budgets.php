<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The account a weekly budget is taken from (its name, like a budget
     * item's account_taken_from): on the settings for the first weekly
     * budget, on weekly_budgets for the extra ones. Blank: "debit", as before.
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('weekly_budget_account')->nullable()->after('weekly_budget_name');
        });

        Schema::table('weekly_budgets', function (Blueprint $table) {
            $table->string('account_taken_from')->nullable()->after('day_of_week');
        });
    }

    public function down(): void
    {
        Schema::table('weekly_budgets', fn (Blueprint $table) => $table->dropColumn('account_taken_from'));
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn('weekly_budget_account'));
    }
};
