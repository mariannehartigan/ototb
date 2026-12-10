<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marks the bills that are mortgage payments, and holds their mortgage
     * details for the Mortgage tab. The details are blank for other bills.
     * A mortgage's amortization date is the bill's end_date; when it is given
     * as a period, amortization_years keeps the period and the end date is
     * worked out from the first due date.
     */
    public function up(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->boolean('is_mortgage')->default(false)->after('tithe');
            $table->decimal('amount_owing', 12, 2)->nullable()->after('is_mortgage');
            $table->decimal('interest_rate', 6, 3)->nullable()->after('amount_owing'); // a percentage, e.g. 4.250
            $table->decimal('amortization_years', 5, 2)->nullable()->after('interest_rate');
        });
    }

    public function down(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->dropColumn(['is_mortgage', 'amount_owing', 'interest_rate', 'amortization_years']);
        });
    }
};
