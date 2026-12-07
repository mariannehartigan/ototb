<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * One row per account. Its amounts over time are in account_balances.
     * (Dated before incomes so incomes can link to it.)
     */
    public function up(): void
    {
        Schema::create('debit_credit_accounts', function (Blueprint $table) {
            $table->id();
            $table->text('description')->nullable();
            $table->enum('type', ['debit', 'credit']);
            $table->foreignIdFor(\App\Models\Account::class, 'account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debit_credit_accounts');
    }
};
