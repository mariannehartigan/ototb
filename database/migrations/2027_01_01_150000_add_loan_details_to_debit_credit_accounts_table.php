<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What kind of account it is (picked in the Accounts tab's "Add an account":
// bank, investment, credit_card, line_of_credit, car_loan, personal_loan,
// student_loan or other; none for one added before), and, where it has
// them, its interest rate, monthly payment and the date it's paid off by.
// Each can be left blank.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debit_credit_accounts', function (Blueprint $table) {
            $table->string('kind', 20)->nullable();
            $table->decimal('interest_rate', 6, 3)->nullable();
            $table->decimal('monthly_payment', 12, 2)->nullable();
            $table->date('end_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('debit_credit_accounts', function (Blueprint $table) {
            $table->dropColumn(['kind', 'interest_rate', 'monthly_payment', 'end_date']);
        });
    }
};
