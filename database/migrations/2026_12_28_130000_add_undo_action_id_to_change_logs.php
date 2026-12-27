<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The save a Change Log entry came from, for its Undo button.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('change_logs', function (Blueprint $table) {
            $table->foreignId('undo_action_id')->nullable()->after('changes')
                ->constrained('undo_actions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('change_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('undo_action_id');
        });
    }
};
