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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'address1')) {
                $table->string('address1')->nullable()->after('country');
            }
            if (!Schema::hasColumn('users', 'address2')) {
                $table->string('address2')->nullable()->after('address1');
            }
            if (!Schema::hasColumn('users', 'city')) {
                $table->string('city')->nullable()->after('address2');
            }
            if (!Schema::hasColumn('users', 'state')) {
                $table->string('state')->nullable()->after('city');
            }
            if (!Schema::hasColumn('users', 'postal_code')) {
                $table->string('postal_code')->nullable()->after('state');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = array_filter(
            ['address1', 'address2', 'city', 'state', 'postal_code'],
            fn (string $column): bool => Schema::hasColumn('users', $column)
        );

        if ($columns === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn($columns);
        });
    }
};
