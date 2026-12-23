<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A one-time change to a bill, income or budget item applies to one bill
     * (or pay, or budget) only.
     * It is a details row with one_time set, followed by a "revert" row (a copy
     * of the details from before the change) that starts the day after that
     * bill or pay; revert_of_detail_id points the revert at its change.
     */
    public function up(): void
    {
        foreach (['planned_expense_details' => 'effective_date', 'planned_income_details' => 'effective_date', 'planned_budget_details' => 'first_date_of_change'] as $table => $after) {
            Schema::table($table, function (Blueprint $table) use ($after) {
                $table->boolean('one_time')->default(false)->after($after);
                $table->unsignedBigInteger('revert_of_detail_id')->nullable()->after('one_time');
            });
        }
    }

    public function down(): void
    {
        foreach (['planned_expense_details', 'planned_income_details', 'planned_budget_details'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['one_time', 'revert_of_detail_id']);
            });
        }
    }
};
