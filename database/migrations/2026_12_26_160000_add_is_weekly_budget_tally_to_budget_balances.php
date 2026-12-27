<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each weekly budget's running tally in the Plan tab's Balances (at the
// bottom of the budget balances), kept like the budget items' balances but
// belonging to the weekly budget (none: the first one, on the settings).
// Ticking an income received pays its weekly budgets and adds them here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->boolean('is_weekly_budget_tally')->default(false)->after('is_five_week_savings');
        });
    }

    public function down(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->dropColumn('is_weekly_budget_tally');
        });
    }
};
