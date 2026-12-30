<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A mortgage's amortization period in years and months (e.g. 29 years 11
// months): the months beyond amortization_years, 0 to 11. Only for bills
// marked is_mortgage.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->unsignedTinyInteger('amortization_months')->nullable()->after('amortization_years');
        });
    }

    public function down(): void
    {
        Schema::table('planned_expenses', function (Blueprint $table) {
            $table->dropColumn('amortization_months');
        });
    }
};
