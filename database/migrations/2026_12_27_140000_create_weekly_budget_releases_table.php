<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The budget days whose weekly budget has gone out of its tally and into its
// items' balances (the Plan tab's Balances), so none is done twice. (A
// table of its own: replanning a month remakes its weekly budget lines.)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_budget_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            // Null: the first weekly budget (on the settings).
            $table->unsignedBigInteger('weekly_budget_id')->nullable();
            $table->date('date');
            $table->timestamps();
            $table->index(['account_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_budget_releases');
    }
};
