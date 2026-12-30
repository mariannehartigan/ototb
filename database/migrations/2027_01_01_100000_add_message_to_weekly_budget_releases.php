<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A budget day applied: its message (e.g. "Weekly Budget December 30th was
// applied"), shown at the top of the Change Log column for the rest of the
// day it was applied (at least an hour), until it's closed with its ×.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_budget_releases', function (Blueprint $table) {
            // Null: nothing to show (e.g. a day only marked done).
            $table->string('message')->nullable()->after('date');
            $table->timestamp('dismissed_at')->nullable()->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('weekly_budget_releases', function (Blueprint $table) {
            $table->dropColumn(['message', 'dismissed_at']);
        });
    }
};
