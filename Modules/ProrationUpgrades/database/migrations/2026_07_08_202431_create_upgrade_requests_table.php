<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upgrade_requests', function (Blueprint $table) {
            $table->id();
            $table->integer('remaining_days_in_cycle')->default(0);
            $table->unsignedBigInteger('invoice_adjustment_id')->nullable();
            $table->unsignedBigInteger('hosting_server_tier_id')->nullable();
            $table->decimal('prorated_amount', 10, 2)->default(0.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upgrade_requests');
    }
};
