<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A month's fifth weekly budget (e.g. a 5th Friday), when its weekly budget
// saves for 5-Friday months: it's paid from the 5-Friday savings, not from an
// income, so its amount is nothing and this has what the savings pay.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->decimal('from_five_week_savings', 12, 2)->nullable()->after('tithe_part');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('from_five_week_savings');
        });
    }
};
