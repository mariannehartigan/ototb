<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// How strong the colours of the pattern behind the boxes are (Colours, in
// the avatar menu): 'light' or 'strong'. Null: medium, as they always were.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('background_intensity', 10)->nullable()->after('background_size');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('background_intensity');
        });
    }
};
