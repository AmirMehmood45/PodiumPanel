<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use ZipArchive;

class ModuleMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private string $packagesPath;

    private string $originalStatuses;

    protected function setUp(): void
    {
        parent::setUp();

        $this->packagesPath = storage_path('framework/testing/module-marketplace');
        $this->originalStatuses = File::exists(base_path('modules_statuses.json'))
            ? File::get(base_path('modules_statuses.json'))
            : "{}\n";

        File::deleteDirectory($this->packagesPath);
        File::ensureDirectoryExists($this->packagesPath);
        File::deleteDirectory(base_path('Modules/TestMarketplacePlugin'));

        config([
            'module_marketplace.packages_path' => $this->packagesPath,
            'module_marketplace.signing_key' => 'test-marketplace-signing-key',
        ]);
    }

    protected function tearDown(): void
    {
        File::put(base_path('modules_statuses.json'), $this->originalStatuses);
        File::deleteDirectory($this->packagesPath);
        File::deleteDirectory(base_path('Modules/TestMarketplacePlugin'));

        parent::tearDown();
    }

    public function test_admin_can_install_signed_reviewed_package_then_enable_and_disable_module(): void
    {
        $this->seed(InitialDataSeeder::class);
        $this->writeSignedPackage('test-marketplace-plugin-1.0.0.zip');

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue(Route::has('admin.module-marketplace.index'));
        $this->assertTrue(Route::has('admin.module-marketplace.install'));

        $this->actingAs($admin)
            ->get(route('admin.module-marketplace.index'))
            ->assertOk()
            ->assertSee('TestMarketplacePlugin')
            ->assertSee('Signed Packages');

        $this->post(route('admin.module-marketplace.install'), [
            'package' => 'test-marketplace-plugin-1.0.0.zip',
        ])->assertRedirect()
            ->assertSessionHas('status', 'Module TestMarketplacePlugin installed in disabled state.');

        $this->assertFileExists(base_path('Modules/TestMarketplacePlugin/module.json'));
        $this->assertFalse($this->moduleStatus('TestMarketplacePlugin'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'Module marketplace install',
        ]);

        $this->post(route('admin.module-marketplace.enable', 'TestMarketplacePlugin'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Module TestMarketplacePlugin enabled.');

        $this->assertTrue($this->moduleStatus('TestMarketplacePlugin'));

        $this->post(route('admin.module-marketplace.disable', 'TestMarketplacePlugin'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Module TestMarketplacePlugin disabled.');

        $this->assertFalse($this->moduleStatus('TestMarketplacePlugin'));
    }

    public function test_admin_api_rejects_signed_package_with_unsafe_archive_path(): void
    {
        $this->seed(InitialDataSeeder::class);
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->writeSignedPackage('unsafe-module.zip', [
            'TestMarketplacePlugin/../../unsafe.php' => '<?php echo "unsafe";',
        ]);

        $this->postJson('/api/v1/admin/module-marketplace/install', [
            'package' => 'unsafe-module.zip',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Module package contains an unsafe archive path.');

        $this->assertDirectoryDoesNotExist(base_path('Modules/TestMarketplacePlugin'));
        $this->assertFileDoesNotExist(base_path('unsafe.php'));
    }

    public function test_unsigned_package_is_not_installable(): void
    {
        $this->seed(InitialDataSeeder::class);
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->writePackage('unsigned-module.zip');

        $this->actingAs($admin)
            ->post(route('admin.module-marketplace.install'), [
                'package' => 'unsigned-module.zip',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Module package checksum and signature sidecars are required.');

        $this->assertDirectoryDoesNotExist(base_path('Modules/TestMarketplacePlugin'));
    }

    /**
     * @param array<string, string> $extraEntries
     */
    private function writeSignedPackage(string $fileName, array $extraEntries = []): void
    {
        $path = $this->writePackage($fileName, $extraEntries);
        $checksum = hash_file('sha256', $path);

        File::put($path . '.sha256', $checksum);
        File::put($path . '.sig', hash_hmac('sha256', $checksum, 'test-marketplace-signing-key'));
    }

    /**
     * @param array<string, string> $extraEntries
     */
    private function writePackage(string $fileName, array $extraEntries = []): string
    {
        $path = $this->packagesPath . DIRECTORY_SEPARATOR . $fileName;
        $zip = new ZipArchive();

        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));

        foreach ($this->packageEntries() + $extraEntries as $entry => $contents) {
            $zip->addFromString($entry, $contents);
        }

        $zip->close();

        return $path;
    }

    /**
     * @return array<string, string>
     */
    private function packageEntries(): array
    {
        $manifest = [
            'name' => 'TestMarketplacePlugin',
            'alias' => 'test-marketplace-plugin',
            'description' => 'Marketplace reviewed test module.',
            'version' => '1.0.0',
            'providers' => [
                'Modules\\TestMarketplacePlugin\\Providers\\TestMarketplacePluginServiceProvider',
            ],
            'files' => [],
            'contract' => [
                'status' => 'marketplace-reviewed',
                'lifecycle' => ['install', 'enable', 'disable', 'upgrade', 'uninstall'],
                'extension_points' => ['admin.web', 'admin.api'],
                'permissions' => ['manage settings'],
                'routes' => [
                    'web' => [
                        'prefix' => 'admin/modules/test-marketplace-plugin',
                        'middleware' => ['web', 'auth', 'verified', 'can:manage settings'],
                    ],
                    'api' => [
                        'prefix' => 'api/v1/admin/modules/test-marketplace-plugin',
                        'middleware' => ['api', 'auth:sanctum', 'can:manage settings'],
                    ],
                ],
                'security' => [
                    'allows_inline_scripts' => false,
                    'allows_external_network_calls' => false,
                    'allows_unscoped_database_writes' => false,
                ],
            ],
        ];

        return [
            'TestMarketplacePlugin/module.json' => json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'TestMarketplacePlugin/Providers/TestMarketplacePluginServiceProvider.php' => <<<'PHP'
<?php

namespace Modules\TestMarketplacePlugin\Providers;

use Illuminate\Support\ServiceProvider;

class TestMarketplacePluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
    }
}
PHP,
            'TestMarketplacePlugin/routes/web.php' => <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:manage settings'])
    ->prefix('admin/modules/test-marketplace-plugin')
    ->name('admin.modules.test-marketplace-plugin.')
    ->group(function () {
        Route::get('/', fn () => response('ok'))->name('index');
    });
PHP,
            'TestMarketplacePlugin/routes/api.php' => <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'can:manage settings'])
    ->prefix('v1/admin/modules/test-marketplace-plugin')
    ->name('admin.modules.test-marketplace-plugin.')
    ->group(function () {
        Route::get('/', fn () => response()->json(['ok' => true]))->name('status');
    });
PHP,
        ];
    }

    private function moduleStatus(string $moduleName): bool
    {
        $statuses = json_decode(File::get(base_path('modules_statuses.json')), true);

        return (bool) ($statuses[$moduleName] ?? false);
    }
}
