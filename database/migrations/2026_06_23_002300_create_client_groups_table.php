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
        Schema::create('client_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color')->nullable();
            $table->decimal('discount_percentage', 5, 2)->default(0.00);
            $table->boolean('exempt_from_suspend')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('company')->nullable()->after('updated_at');
            $table->string('country', 2)->nullable()->after('company');
            $table->foreignId('client_group_id')->nullable()->after('google_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['client_group_id']);
            $table->dropColumn(['company', 'country', 'client_group_id']);
        });

        Schema::dropIfExists('client_groups');
    }
};
