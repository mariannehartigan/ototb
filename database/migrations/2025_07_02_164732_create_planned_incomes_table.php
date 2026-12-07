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
        Schema::create('planned_incomes', function (Blueprint $table) {
            $table->id();
            $table->text('description')->nullable();
            $table->date('start_date')->default(now())->nullable();
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignIdFor(\App\Models\DebitCreditAccount::class, 'debit_credit_account_id')->nullable()->references('id')->on('debit_credit_accounts')->nullOnDelete();
            $table->foreignIdFor(\App\Models\Account::class, 'account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planned_incomes');
    }
};
