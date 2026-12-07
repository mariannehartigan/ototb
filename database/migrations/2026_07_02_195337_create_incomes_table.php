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
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\Account::class, 'account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->date('date')->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->decimal('remaining', 12, 2)->nullable();
            $table->boolean('received')->default(false);
            $table->boolean('tithe')->default(false);
            $table->foreignIdFor(\App\Models\DebitCreditAccount::class, 'debit_credit_account_id')->nullable()->references('id')->on('debit_credit_accounts')->nullOnDelete();
            $table->foreignIdFor(App\Models\PlannedIncome::class)->nullable()->references('id')->on('planned_incomes')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
