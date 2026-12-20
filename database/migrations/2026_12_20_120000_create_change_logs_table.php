<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The Change Log tab: every change a user makes to an account's Income,
// Bills, Budget, Accounts, Plan or Mortgage (not the plan being regenerated).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Income, Bills, Budget, Accounts, Plan or Mortgage.
            $table->string('section');
            // What was changed, e.g. "Hydro" or "Pay (Dec 5, 2026)".
            $table->string('item');
            // added, changed or removed.
            $table->string('action');
            // [{ field, from, to }], already worded for the page.
            $table->json('changes')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_logs');
    }
};
