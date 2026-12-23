<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Whether a bill is preauthorized (taken from the account automatically).
// On by default, existing bills too.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->boolean('preauthorized')->default(true)->after('tithe');
        });
    }

    public function down(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->dropColumn('preauthorized');
        });
    }
};
