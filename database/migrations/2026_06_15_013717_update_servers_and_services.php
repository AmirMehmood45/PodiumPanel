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
        Schema::table('servers', function (Blueprint $table) {
            $table->string('type')->default('cpanel')->after('ip_address');
            $table->string('username')->default('root')->after('type');
            $table->string('nameserver_1')->nullable()->after('status');
            $table->string('nameserver_1_ip')->nullable()->after('nameserver_1');
            $table->string('nameserver_2')->nullable()->after('nameserver_1_ip');
            $table->string('nameserver_2_ip')->nullable()->after('nameserver_2');
        });

        Schema::table('client_services', function (Blueprint $table) {
            $table->unsignedBigInteger('server_id')->nullable()->after('product_id')->index();
            $table->string('username')->nullable()->after('server_id'); // cPanel username
            $table->text('password')->nullable()->after('username'); // Encrypted cPanel password
            
            $table->foreign('server_id')->references('id')->on('servers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('client_services', function (Blueprint $table) {
            $table->dropForeign(['server_id']);
            $table->dropColumn(['server_id', 'username', 'password']);
        });

        Schema::table('servers', function (Blueprint $table) {
            $table->dropColumn(['username', 'nameserver_1', 'nameserver_1_ip', 'nameserver_2', 'nameserver_2_ip']);
        });
    }
};
