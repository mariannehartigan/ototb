<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->text('description')->nullable();
            $table->enum('type', ['debit', 'credit']);
            $table->decimal('amount', 12, 2)->nullable();
            $table->date('date')->nullable();
            // Changing an amount adds a new entry; later entries point to the account's first entry.
            $table->foreignId('original_account_id')->nullable()->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreignIdFor(\App\Models\User::class, 'user_id')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
