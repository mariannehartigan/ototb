<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Balances typed straight into the Plan tab's Balances (a description and an
// amount, not on the Budget tab). A change adds an entry, like the other
// balances; plan_only_group ties a line's entries together (its first
// entry's id).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->boolean('is_plan_only')->default(false)->after('is_tithe');
            $table->unsignedBigInteger('plan_only_group')->nullable()->after('is_plan_only');
        });
    }

    public function down(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->dropColumn(['is_plan_only', 'plan_only_group']);
        });
    }
};
