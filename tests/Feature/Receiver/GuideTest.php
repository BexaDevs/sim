<?php

namespace Tests\Feature\Receiver;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_gives_each_customer_the_app_and_download_links(): void
    {
        config(['app.url' => 'https://s.bexaplus.com']);
        $props = $this->actingAs(User::factory()->create())->get('/app/guide?welcome=1')->assertOk()->viewData('page')['props'];

        $this->assertSame('Receiver::Guide', $this->get('/app/guide')->viewData('page')['component']);
        $this->assertSame('https://s.bexaplus.com/app', $props['iphoneUrl']);
        $this->assertSame('https://s.bexaplus.com/download/simping.apk', $props['apkUrl']);
        $this->assertTrue($props['welcome']);
    }

    public function test_guide_uses_the_configured_apk_link_and_needs_login(): void
    {
        Settings::set('apk_url', 'https://cdn.example.com/simping.apk');
        $props = $this->actingAs(User::factory()->create())->get('/app/guide')->viewData('page')['props'];
        $this->assertSame('https://cdn.example.com/simping.apk', $props['apkUrl']);
        $this->assertFalse($props['welcome']);

        auth()->logout();
        $this->get('/app/guide')->assertRedirect('/login');
    }
}
