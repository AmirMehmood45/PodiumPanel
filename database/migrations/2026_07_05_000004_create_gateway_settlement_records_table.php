<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_settlement_records', function (Blueprint $table): void {
            $table->id();
            $table->string('gateway')->index();
            $table->string('provider_event_id');
            $table->string('provider_transaction_id')->index();
            $table->string('type')->default('payment')->index();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('USD')->index();
            $table->dateTime('settled_at')->nullable()->index();
            $table->dateTime('imported_at')->index();
            $table->foreignId('imported_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('matched_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->decimal('local_amount', 15, 2)->nullable();
            $table->decimal('variance', 15, 2)->default(0);
            $table->string('reconciliation_status')->index();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'provider_event_id']);
            $table->index(['gateway', 'currency', 'reconciliation_status'], 'gateway_settlement_summary_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_settlement_records');
    }
};
