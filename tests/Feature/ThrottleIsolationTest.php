<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ThrottleIsolationTest extends TestCase
{
    use RefreshDatabase;

    /** Phones on one Wi-Fi share an IP: using up one limit must not block sign-in or the app download. */
    public function test_failed_logins_do_not_use_up_the_download_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'wrong']);
        }
        // 200 or 404 (no APK installed here): only the counter matters.
        $this->get('/download/simping.apk')->assertHeader('X-RateLimit-Remaining', '19');
    }

    public function test_every_limit_has_its_own_counter(): void
    {
        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $m) {
                if (is_string($m) && str_starts_with($m, 'throttle:')) {
                    $this->assertMatchesRegularExpression('/^throttle:\d+,\d+,[a-z-]+$/', $m, $route->uri());
                }
            }
        }
    }
}
