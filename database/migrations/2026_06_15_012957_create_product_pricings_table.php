<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('product_pricings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->string('currency_code', 3)->default('USD');
            $table->decimal('setup_fee', 15, 2)->default(0);
            $table->decimal('monthly', 15, 2)->nullable();
            $table->decimal('quarterly', 15, 2)->nullable();
            $table->decimal('semi_annually', 15, 2)->nullable();
            $table->decimal('annually', 15, 2)->nullable();
            $table->decimal('biennially', 15, 2)->nullable();
            $table->decimal('triennially', 15, 2)->nullable();
            $table->timestamps();
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }
    public function down(): void { Schema::dropIfExists('product_pricings'); }
};
