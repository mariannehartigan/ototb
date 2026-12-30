<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The pattern behind the boxes (Colours, in the avatar menu), drawn in the
// theme's colours, e.g. 'stripes'. Null: the first one (leaves); 'plain': none.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('background_pattern', 20)->nullable()->after('theme_color');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('background_pattern');
        });
    }
};
