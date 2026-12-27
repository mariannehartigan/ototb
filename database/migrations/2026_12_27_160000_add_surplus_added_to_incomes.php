<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What a received income has put into Month surplus/shortage (its Remaining
// then), so a later change to its Remaining (e.g. a rerun) can be followed.
// Null: not counted (not received, or received before there was one).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->decimal('surplus_added', 12, 2)->nullable()->after('received');
        });
    }

    public function down(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->dropColumn('surplus_added');
        });
    }
};
