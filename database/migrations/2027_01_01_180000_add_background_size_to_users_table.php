<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// How big the pattern behind the boxes is drawn (Colours, in the avatar
// menu): 'medium' or 'large'. Null: small, the size it always was.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('background_size', 10)->nullable()->after('background_pattern');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('background_size');
        });
    }
};
