<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where a reconciled expense was bought (Reconcile Expense's Store): each
     * account's own list, typed in as they come up.
     */
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['account_id', 'name']);
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('from_account')
                ->constrained('stores')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('store_id');
        });
        Schema::dropIfExists('stores');
    }
};
