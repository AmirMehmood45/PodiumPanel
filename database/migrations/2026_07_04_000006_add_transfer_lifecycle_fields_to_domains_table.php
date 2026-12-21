<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domains', function (Blueprint $table): void {
            $table->string('transfer_status')->nullable()->after('status')->index();
            $table->string('transfer_order_id')->nullable()->after('transfer_status');
            $table->unsignedTinyInteger('transfer_years')->nullable()->after('transfer_order_id');
            $table->text('transfer_auth_code')->nullable()->after('transfer_years');
            $table->timestamp('transfer_requested_at')->nullable()->after('transfer_auth_code');
            $table->timestamp('transfer_last_checked_at')->nullable()->after('transfer_requested_at');
            $table->timestamp('transfer_completed_at')->nullable()->after('transfer_last_checked_at');
            $table->text('transfer_failure_reason')->nullable()->after('transfer_completed_at');
            $table->json('transfer_metadata')->nullable()->after('transfer_failure_reason');
        });
    }

    public function down(): void
    {
        Schema::table('domains', function (Blueprint $table): void {
            $table->dropColumn([
                'transfer_status',
                'transfer_order_id',
                'transfer_years',
                'transfer_auth_code',
                'transfer_requested_at',
                'transfer_last_checked_at',
                'transfer_completed_at',
                'transfer_failure_reason',
                'transfer_metadata',
            ]);
        });
    }
};
