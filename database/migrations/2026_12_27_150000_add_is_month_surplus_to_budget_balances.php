<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The Plan tab's "Month surplus/shortage" balance: each income ticked
// received adds its Remaining (unticked: takes it off again).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->boolean('is_month_surplus')->default(false)->after('is_tithe');
        });
    }

    public function down(): void
    {
        Schema::table('budget_balances', function (Blueprint $table) {
            $table->dropColumn('is_month_surplus');
        });
    }
};
