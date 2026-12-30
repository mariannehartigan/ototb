<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A credit account's statement, typed in on the Current tab's Credit box:
// when its payment is due, the statement's balance and the minimum payment.
// And whether that box shows the minimum payment (its cog).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debit_credit_accounts', function (Blueprint $table) {
            $table->date('due_date')->nullable();
            $table->decimal('statement_balance', 12, 2)->nullable();
            $table->decimal('minimum_payment', 12, 2)->nullable();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('show_minimum_payment')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('debit_credit_accounts', function (Blueprint $table) {
            $table->dropColumn(['due_date', 'statement_balance', 'minimum_payment']);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('show_minimum_payment');
        });
    }
};
