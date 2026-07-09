<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoicing_tax_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->decimal('level_1_tax_percentage', 5, 2)->default(0.00);
            $table->decimal('level_2_tax_percentage', 5, 2)->default(0.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoicing_tax_rules');
    }
};
