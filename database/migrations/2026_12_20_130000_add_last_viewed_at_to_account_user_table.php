<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the user last viewed the account, so the My accounts menu can list
     * the accounts most recently viewed first.
     */
    public function up(): void
    {
        Schema::table('account_user', function (Blueprint $table) {
            $table->timestamp('last_viewed_at')->nullable()->after('readonly');
        });
    }

    public function down(): void
    {
        Schema::table('account_user', function (Blueprint $table) {
            $table->dropColumn('last_viewed_at');
        });
    }
};
