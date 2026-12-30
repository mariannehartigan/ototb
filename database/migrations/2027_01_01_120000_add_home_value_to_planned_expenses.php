<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A mortgage's Value of home (the Mortgage box on the Data tab), at the end
// of its line. Only for bills marked is_mortgage, like amount_owing.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->decimal('home_value', 12, 2)->nullable()->after('amortization_years');
        });
    }

    public function down(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->dropColumn('home_value');
        });
    }
};
