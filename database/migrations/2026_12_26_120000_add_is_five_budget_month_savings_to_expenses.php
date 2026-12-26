<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A weekly budget's "Save for 5-Friday months" amount is its own line in the
// plan (e.g. "5-Friday December 26"), marked by this.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->boolean('is_five_budget_month_savings')->default(false)->after('is_weekly_budget');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('is_five_budget_month_savings');
        });
    }
};
