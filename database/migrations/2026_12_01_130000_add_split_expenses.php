<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('split_expenses')->default(true)->after('id');
        });

        // Pieces of one split expense share the same split_group.
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('split_group')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('split_expenses');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('split_group');
        });
    }
};
