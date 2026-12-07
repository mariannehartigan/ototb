<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Changing an account's amount adds a new entry here, dated that day.
     */
    public function up(): void
    {
        Schema::create('account_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\DebitCreditAccount::class, 'debit_credit_account_id')->references('id')->on('debit_credit_accounts')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            $table->date('date')->nullable();
            $table->foreignIdFor(\App\Models\Account::class, 'account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_balances');
    }
};
