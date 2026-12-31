<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A change of a balance typed into its history on the Plan tab can say who
// made it ("By"), other than the person signed in: kept as typed.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('by_name', 60)->nullable()->after('user_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['budget_balances', 'account_balances'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('by_name');
            });
        }
    }
};
