<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each edit made to one change of a balance after it was made (its date,
// how much it changed, its description or who it was by): shown under it
// when it's opened in Reconcile Expense from a Budget or Credit line's list.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balance_change_edits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            // "budget" (a budget balance's change) or "account" (a bank or
            // credit account's).
            $table->string('kind', 10);
            // The change edited (a budget_balances or account_balances row).
            $table->unsignedBigInteger('entry_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // date, change, note or by.
            $table->string('field', 20);
            $table->string('from')->nullable();
            $table->string('to')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'kind', 'entry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_change_edits');
    }
};
