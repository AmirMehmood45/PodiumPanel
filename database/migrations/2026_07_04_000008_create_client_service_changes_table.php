<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_service_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_service_id')->constrained('client_services')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('from_product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('to_product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('status')->default('pending_payment')->index();
            $table->string('billing_cycle');
            $table->decimal('old_recurring_amount', 15, 2);
            $table->decimal('new_recurring_amount', 15, 2);
            $table->decimal('prorated_amount', 15, 2)->default(0);
            $table->unsignedInteger('remaining_days')->default(0);
            $table->unsignedInteger('total_cycle_days')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['client_service_id', 'status']);
            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_service_changes');
    }
};
