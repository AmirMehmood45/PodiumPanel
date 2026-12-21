<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->uuid('entry_uuid')->unique();
            $table->string('posting_key')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_adjustment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_type')->index();
            $table->unsignedBigInteger('source_id')->index();
            $table->string('event')->index();
            $table->dateTime('ledger_date')->index();
            $table->string('account')->index();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('currency', 3)->default('USD')->index();
            $table->string('description');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['source_type', 'source_id', 'event']);
            $table->index(['invoice_id', 'ledger_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_ledger_entries');
    }
};
