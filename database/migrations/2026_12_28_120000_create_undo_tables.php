<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Undo: each change a person makes (one save: e.g. ticking an income
// received, with everything that does) and the rows it added, changed or
// removed, as they were before and after, so it can be put back.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('undo_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // e.g. "Changed Paycheque (Dec 15)".
            $table->string('label');
            // False: it changed things in a way that can't be put back yet.
            $table->boolean('undoable')->default(true);
            $table->timestamp('undone_at')->nullable();
            // Its Change Log entries ({section, item, action, changes}), so
            // undoing it can say so there (e.g. "Re-added").
            $table->json('change_logs')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'user_id', 'id']);
        });

        Schema::create('undo_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('undo_action_id')->constrained('undo_actions')->cascadeOnDelete();
            $table->string('table');
            $table->unsignedBigInteger('row_id');
            // created, updated or deleted.
            $table->string('op');
            $table->json('before')->nullable();
            $table->json('after')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('undo_rows');
        Schema::dropIfExists('undo_actions');
    }
};
