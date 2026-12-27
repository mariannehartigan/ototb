<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each change of a balance on the Plan tab's right (budget balances and
// credit accounts) can have an explanation typed with it (note), says who
// made it (user_id), and, when the app made it (e.g. ticking a pay
// received), why (source).
return new class extends Migration
{
    public function up(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('note', 255)->nullable();
                $table->string('source', 255)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['note', 'source', 'user_id']);
            });
        }
    }
};
