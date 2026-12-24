<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * More than one weekly budget (Budget tab, Weekly section).
     *
     * The first weekly budget is the one on the settings (its day and whether
     * it's used, with their changes over time); it can now have a name too.
     * Each extra one is a weekly_budgets row with its own name and day.
     * A weekly budget item (planned_budgets) and a planned weekly budget
     * (expenses) say which weekly budget they're for: null for the first.
     */
    public function up(): void
    {
        Schema::create('weekly_budgets', function (Blueprint $table) {
            $table->id();
            // Blank shows as "Weekly Budget".
            $table->string('name')->nullable();
            $table->string('day_of_week');
            $table->foreignIdFor(\App\Models\Account::class, 'account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->string('weekly_budget_name')->nullable()->after('split_expenses_minimum');
        });

        Schema::table('planned_budgets', function (Blueprint $table) {
            $table->unsignedBigInteger('weekly_budget_id')->nullable()->after('description');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('weekly_budget_id')->nullable()->after('is_weekly_budget');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn('weekly_budget_id'));
        Schema::table('planned_budgets', fn (Blueprint $table) => $table->dropColumn('weekly_budget_id'));
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn('weekly_budget_name'));
        Schema::dropIfExists('weekly_budgets');
    }
};
