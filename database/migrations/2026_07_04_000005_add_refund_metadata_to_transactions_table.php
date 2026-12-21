<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreignId('refunded_transaction_id')
                ->nullable()
                ->after('transaction_id')
                ->constrained('transactions')
                ->nullOnDelete();
            $table->string('provider_status')->nullable()->after('status')->index();
            $table->json('metadata')->nullable()->after('provider_status');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropForeign(['refunded_transaction_id']);
            $table->dropColumn(['refunded_transaction_id', 'provider_status', 'metadata']);
        });
    }
};
