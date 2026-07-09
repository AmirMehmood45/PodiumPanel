<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('queue_name')->nullable();
            $table->text('error_tracking_context')->nullable();
            $table->decimal('execution_time_tracker', 8, 2)->default(0.00);
            $table->integer('failed_attempts')->default(0);
            $table->boolean('manual_retry_indicator')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_metrics');
    }
};
