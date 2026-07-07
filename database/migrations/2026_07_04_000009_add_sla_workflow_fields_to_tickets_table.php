<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('first_response_due_at')->nullable()->after('assigned_to')->index();
            $table->timestamp('resolution_due_at')->nullable()->after('first_response_due_at')->index();
            $table->timestamp('first_responded_at')->nullable()->after('resolution_due_at');
            $table->timestamp('resolved_at')->nullable()->after('first_responded_at');
            $table->string('sla_status')->default('pending')->after('resolved_at')->index();
            $table->timestamp('escalated_at')->nullable()->after('sla_status');
            $table->text('escalation_reason')->nullable()->after('escalated_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn([
                'first_response_due_at',
                'resolution_due_at',
                'first_responded_at',
                'resolved_at',
                'sla_status',
                'escalated_at',
                'escalation_reason',
            ]);
        });
    }
};
