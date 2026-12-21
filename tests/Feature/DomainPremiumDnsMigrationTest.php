<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DomainPremiumDnsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_premium_dns_migration_down_drops_added_column(): void
    {
        $migration = require database_path('migrations/2026_06_17_213333_add_premium_dns_to_domains_table.php');

        $this->assertTrue(Schema::hasColumn('domains', 'premium_dns'));

        try {
            $migration->down();

            $this->assertFalse(Schema::hasColumn('domains', 'premium_dns'));
            $this->assertTrue(Schema::hasColumn('domains', 'privacy_protection'));
        } finally {
            if (! Schema::hasColumn('domains', 'premium_dns')) {
                $migration->up();
            }
        }
    }
}
