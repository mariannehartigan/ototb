<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A person's own backgrounds (Colours / Background: "Make your own"): a
// word they typed, e.g. Cats, and the picture found for it, scattered like
// the leaves: an emoji, or a simple drawing from the icon search (its SVG,
// cleaned, and how big it's drawn). Picked one: users.background_pattern
// is custom-<id>.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_backgrounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->string('emoji', 32)->nullable();
            $table->text('icon_body')->nullable();
            $table->unsignedSmallInteger('icon_width')->nullable();
            $table->unsignedSmallInteger('icon_height')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_backgrounds');
    }
};
