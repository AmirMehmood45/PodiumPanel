<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['billing_cycle']);
            $table->dropColumn(['price', 'setup_fee', 'billing_cycle']);
            
            $table->string('pricing_type')->default('recurring')->after('description'); // free, one-time, recurring
            $table->boolean('require_domain')->default(false)->after('pricing_type');
            $table->string('auto_setup')->default('payment')->after('require_domain'); // payment, manual, accept
            $table->boolean('is_active')->default(true)->after('auto_setup');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('setup_fee', 15, 2)->default(0);
            $table->string('billing_cycle')->default('monthly');
            
            $table->dropColumn(['pricing_type', 'require_domain', 'auto_setup', 'is_active']);
        });
    }
};
