<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->foreignId('client_service_id')->nullable()->after('product_id')->constrained('client_services')->nullOnDelete();
            $table->string('billing_cycle')->nullable()->after('client_service_id');
            $table->string('domain')->nullable()->after('billing_cycle');
            $table->string('coupon_code')->nullable()->after('domain');
            $table->string('fraud_reason')->nullable()->after('notes');
            $table->timestamp('reviewed_at')->nullable()->after('fraud_reason');
            $table->foreignId('reviewed_by_id')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by_id']);
            $table->dropForeign(['client_service_id']);
            $table->dropForeign(['product_id']);
            $table->dropColumn([
                'product_id',
                'client_service_id',
                'billing_cycle',
                'domain',
                'coupon_code',
                'fraud_reason',
                'reviewed_at',
                'reviewed_by_id',
            ]);
        });
    }
};
