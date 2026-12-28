<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What a reconciled expense was (Reconcile Expense's Description), and
     * what each part split off was (each split's own description). They're
     * also the explanations on the balances they change (the Plan tab's
     * history).
     */
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->string('description')->nullable()->after('receipt_total');
        });
        Schema::table('receipt_allocated_to', function (Blueprint $table) {
            $table->string('description')->nullable()->after('allocated_to');
        });
    }

    public function down(): void
    {
        Schema::table('receipt_allocated_to', function (Blueprint $table) {
            $table->dropColumn('description');
        });
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
