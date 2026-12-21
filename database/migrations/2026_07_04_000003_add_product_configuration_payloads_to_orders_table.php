<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->json('selected_addon_ids')->nullable()->after('coupon_code');
            $table->json('selected_configurable_options')->nullable()->after('selected_addon_ids');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['selected_addon_ids', 'selected_configurable_options']);
        });
    }
};
