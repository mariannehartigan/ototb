<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A weekly budget line's tithe part: what of it is its tithe items. Tithe
// items count toward the 10% tithe, so the plan keeps it (also for a paid
// line, when the month is planned again).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->decimal('tithe_part', 12, 2)->nullable()->after('automatically_generated_tithe');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('tithe_part');
        });
    }
};
