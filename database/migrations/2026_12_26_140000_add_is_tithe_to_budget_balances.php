<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The account's Tithe balance in the Plan tab's Balances (shown while Tithe
// is ticked in its settings), kept like the budget items' balances.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->boolean('is_tithe')->default(false)->after('weekly_budget_id');
        });
    }

    public function down(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->dropColumn('is_tithe');
        });
    }
};
