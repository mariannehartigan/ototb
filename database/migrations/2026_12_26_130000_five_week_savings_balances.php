<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A weekly budget's "Save for 5-Friday months" has a balance in the Plan
// tab's Balances (e.g. "5-Friday"), kept like the budget items' balances but
// belonging to the weekly budget (none: the first one, on the settings).
// The savings aren't a line of their own in the plan after all, so the
// expenses column for that (2026_12_26_120000) goes again.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->unsignedBigInteger('planned_budget_id')->nullable()->change();
            $table->boolean('is_five_week_savings')->default(false)->after('planned_budget_id');
            $table->foreignId('weekly_budget_id')->nullable()->after('is_five_week_savings')
                ->constrained('weekly_budgets')->cascadeOnDelete();
        });

        if (Schema::hasColumn('expenses', 'is_five_budget_month_savings')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('is_five_budget_month_savings');
            });
        }
    }

    public function down(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('weekly_budget_id');
            $table->dropColumn('is_five_week_savings');
        });
    }
};
