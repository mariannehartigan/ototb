<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where each person left the Plan tab on each account (Expanded or
     * Condensed, and the row at the top), so a refresh or another computer
     * opens it there again (see PlanViewController).
     */
    public function up(): void
    {
        Schema::table('account_user', function (Blueprint $table) {
            $table->json('plan_view')->nullable()->after('last_viewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('account_user', function (Blueprint $table) {
            $table->dropColumn('plan_view');
        });
    }
};
