<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transactions imported from a bank's download file (Reconcile Expense's
     * "To reconcile" list), and which of the account's bank and credit card
     * accounts each account in those files is.
     */
    public function up(): void
    {
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            // The account in the file, e.g. "Chequing 0567" (the last 4
            // digits of its number only).
            $table->string('bank_account', 60);
            $table->date('date');
            $table->string('description', 255);
            // As in the file: less than 0 is money out.
            $table->decimal('amount', 12, 2);
            // The same transaction imported again (an overlapping file) is
            // left out.
            $table->string('fingerprint', 64);
            // Taken off the list without reconciling it (e.g. a transfer).
            $table->boolean('skipped')->default(false);
            // Reconciled: the expense it became (Undo deletes that, and it's
            // back on the list).
            $table->foreignId('receipt_id')->nullable()->constrained('receipts')->nullOnDelete();
            $table->timestamps();
            $table->unique(['account_id', 'fingerprint']);
        });

        Schema::create('bank_account_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('bank_account', 60);
            $table->foreignId('debit_credit_account_id')->constrained('debit_credit_accounts')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['account_id', 'bank_account']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_account_links');
        Schema::dropIfExists('bank_transactions');
    }
};
