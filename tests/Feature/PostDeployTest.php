<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PostDeployTest extends TestCase
{
    use RefreshDatabase;

    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->marker = base_path('deploy/pending');
        config(['simping.optimize_after_deploy' => false, 'simping.admin_email' => null, 'simping.admin_password' => null]);
    }

    protected function tearDown(): void
    {
        File::delete($this->marker);
        @rmdir(dirname($this->marker));
        parent::tearDown();
    }

    private function writeMarker(string $sha = 'abc1234'): void
    {
        File::ensureDirectoryExists(dirname($this->marker));
        File::put($this->marker, $sha);
    }

    public function test_post_deploy_does_nothing_without_marker(): void
    {
        $this->artisan('simping:post-deploy')->assertSuccessful();
        $this->assertNull(Settings::get('vapid_public'));
    }

    public function test_post_deploy_migrates_creates_admin_and_removes_marker(): void
    {
        if (! @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC])) {
            $this->markTestSkipped('OpenSSL cannot create EC keys here (on XAMPP set OPENSSL_CONF to its openssl.cnf).');
        }
        config(['simping.admin_email' => 'owner@example.com', 'simping.admin_password' => 'secret-pass-123']);
        $this->writeMarker('deadbee');

        $this->artisan('simping:post-deploy')->assertSuccessful();

        $this->assertFileDoesNotExist($this->marker);
        $this->assertTrue(User::where('email', 'owner@example.com')->firstOrFail()->hasRole('super-admin'));
        $this->assertNotEmpty(Settings::get('vapid_public'));
        $this->assertStringContainsString('deadbee', File::get(storage_path('logs/deploy.log')));

        // Second deploy: an existing super-admin is never touched or duplicated.
        $this->writeMarker('cafe123');
        $this->artisan('simping:post-deploy')->assertSuccessful();
        $this->assertSame(1, User::role('super-admin')->count());
    }

    public function test_post_deploy_keeps_marker_on_failure(): void
    {
        $dir = storage_path('framework/testing/bad-migrations');
        File::ensureDirectoryExists($dir);
        File::put("{$dir}/2099_01_01_000000_explode.php", "<?php\nreturn new class extends Illuminate\\Database\\Migrations\\Migration { public function up(): void { throw new RuntimeException('boom'); } };\n");
        app('migrator')->path($dir);
        $this->writeMarker('bad0001');

        try {
            $this->artisan('simping:post-deploy')->assertFailed();
        } finally {
            File::deleteDirectory($dir);
        }

        $this->assertFileExists($this->marker);
        $this->assertStringContainsString('boom', File::get(storage_path('logs/deploy.log')));
    }

    public function test_post_deploy_is_scheduled_every_minute(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->filter(fn ($e) => str_contains($e->command ?? '', 'simping:post-deploy'));
        $this->assertSame('* * * * *', $events->first()?->expression);
    }

    /** A fresh server: empty database, and the cache store is the database (cache tables come with the migrations). */
    private function freshServerWithoutCacheTables(): void
    {
        config(['cache.default' => 'database']);
        \Illuminate\Support\Facades\Schema::drop('cache_locks');
        \Illuminate\Support\Facades\Schema::drop('cache');
        \Illuminate\Support\Facades\DB::table('migrations')->where('migration', '0001_01_01_000001_create_cache_table')->delete();
        app('cache')->forgetDriver('database');
    }

    public function test_scheduler_overlap_checks_work_before_the_cache_tables_exist(): void
    {
        $this->freshServerWithoutCacheTables();

        foreach (app(\Illuminate\Console\Scheduling\Schedule::class)->events() as $event) {
            $this->assertFalse($event->mutex->exists($event), $event->command);
        }
    }

    public function test_post_deploy_runs_before_the_cache_tables_exist(): void
    {
        $this->freshServerWithoutCacheTables();
        $this->writeMarker('fresh01');

        $this->artisan('simping:post-deploy')->assertSuccessful();

        $this->assertFileDoesNotExist($this->marker);
    }
}