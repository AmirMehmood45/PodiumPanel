<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'credit_balance')) {
            return;
        }

        if (Schema::hasColumn('users', 'balance')) {
            DB::statement('UPDATE users SET balance = COALESCE(balance, 0) + COALESCE(credit_balance, 0)');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('credit_balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'credit_balance')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('credit_balance', 10, 2)->default(0.00)->after('status');
        });
    }
};
