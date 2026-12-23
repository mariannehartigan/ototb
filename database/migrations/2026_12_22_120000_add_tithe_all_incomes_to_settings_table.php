<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tithe from all incomes (true) or only from the incomes marked tithe on the
// Income tab (false). Existing accounts keep their per-income choices.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('tithe_all_incomes')->default(false)->after('tithe');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('tithe_all_incomes');
        });
    }
};
