<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * A receipt is split between budgets (receipt_allocated_to). Each of those
     * has one or more amounts, each at a sales tax rate (receipt_allocated_to_amounts).
     */
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\Account::class, 'account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->decimal('receipt_total', 12, 2)->default(0);
            // The debit or credit account it was paid from.
            $table->foreignIdFor(\App\Models\DebitCreditAccount::class, 'from_account')->nullable()->references('id')->on('debit_credit_accounts')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('receipt_allocated_to', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\Receipt::class, 'receipt_id')->references('id')->on('receipts')->cascadeOnDelete();
            // The budget (description from budget_balances) this part of the receipt goes to.
            $table->text('allocated_to')->nullable();
            $table->timestamps();
        });

        Schema::create('receipt_allocated_to_amounts', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\ReceiptAllocatedTo::class, 'receipt_allocated_to_id')->references('id')->on('receipt_allocated_to')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->default(0);
            // As a percentage, e.g. 13 for 13%. 0 for amounts with no tax.
            $table->decimal('sales_tax_rate', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_allocated_to_amounts');
        Schema::dropIfExists('receipt_allocated_to');
        Schema::dropIfExists('receipts');
    }
};
