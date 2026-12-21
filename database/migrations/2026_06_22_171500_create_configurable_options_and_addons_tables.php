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
        Schema::create('configurable_option_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('configurable_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('configurable_option_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('configurable_option_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('configurable_option_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('pricing_monthly', 10, 2)->default(0.00);
            $table->decimal('pricing_annually', 10, 2)->default(0.00);
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_addons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('pricing_monthly', 10, 2)->default(0.00);
            $table->decimal('pricing_annually', 10, 2)->default(0.00);
            $table->decimal('setup_fee', 10, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('product_configurable_option_group', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('configurable_option_group_id');

            $table->index('configurable_option_group_id', 'prod_conf_opt_grp_id_fk');
            $table->foreign('configurable_option_group_id', 'prod_conf_opt_grp_id_fk')
                ->references('id')
                ->on('configurable_option_groups')
                ->cascadeOnDelete();
        });

        Schema::create('product_product_addon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_addon_id')->constrained()->cascadeOnDelete();
        });

        Schema::create('client_service_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('configurable_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('configurable_option_value_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('client_service_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_addon_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('active');
            $table->decimal('recurring_amount', 10, 2)->default(0.00);
            $table->string('billing_cycle');
            $table->date('next_due_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_service_addons');
        Schema::dropIfExists('client_service_options');
        Schema::dropIfExists('product_product_addon');
        Schema::dropIfExists('product_configurable_option_group');
        Schema::dropIfExists('product_addons');
        Schema::dropIfExists('configurable_option_values');
        Schema::dropIfExists('configurable_options');
        Schema::dropIfExists('configurable_option_groups');
    }
};
