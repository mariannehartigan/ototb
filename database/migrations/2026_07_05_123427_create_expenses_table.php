<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\PlannedBudget::class, 'planned_budget_id')->nullable()->references('id')->on('planned_budgets');
            $table->foreignIdFor(\App\Models\PlannedBudgetDetail::class, 'planned_budget_detail_id')->nullable()->references('id')->on('planned_budget_details');
            $table->date('month_year')->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->date('date')->nullable();
            $table->string('fixed_or_variable')->nullable();
            $table->text('account_taken_from')->nullable();
            $table->string('manual_or_automatic')->nullable();
            $table->boolean('tithe')->nullable();
            $table->boolean('automatically_generated_tithe')->default(false);
            $table->boolean('is_weekly_budget')->default(false);            
            $table->boolean('paid')->default(false);
            $table->text('notes')->nullable();
            $table->foreignIdFor(\App\Models\Income::class, 'income_id')->nullable()->references('id')->on('incomes');
            $table->foreignIdFor(\App\Models\PlannedExpense::class, 'planned_expense_id')->nullable()->references('id')->on('planned_expenses');
            $table->unsignedInteger('position')->default(0);
            $table->string('split_group')->nullable(); // pieces of one split expense share this
            $table->foreignIdFor(\App\Models\Account::class, 'account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
