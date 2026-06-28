<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('subject');
            $table->string('status')->default('open')->index(); // open, answered, client-reply, closed
            $table->string('priority')->default('medium')->index(); // low, medium, high
            $table->string('department')->default('support')->index(); // support, billing, technical
            $table->unsignedBigInteger('assigned_to')->nullable()->index(); // Staff ID
            $table->text('ai_summary')->nullable(); // AI generated summary of the ticket
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
