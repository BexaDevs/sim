<?php

namespace Tests\Feature\Receiver;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\MakesLines;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use MakesLines;
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/app', '/app/lines/1', '/app/pair', '/app/lines/1/pay', '/app/settings'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_home_lists_the_customers_lines_only(): void
    {
        $me = User::factory()->create();
        $mine = $this->makeLine($me);
        $this->makeLine(User::factory()->create());

        $this->actingAs($me)->get('/app')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Receiver::Home', false)
            ->has('lines', 1)
            ->where('lines.0.id', $mine->id));
    }

    public function test_line_and_pay_pages_show_own_line_and_404_for_others(): void
    {
        $me = User::factory()->create();
        $mine = $this->makeLine($me);
        $theirs = $this->makeLine(User::factory()->create());
        Settings::set('price_micro_per_month', 5_000_000);

        $this->actingAs($me)->get("/app/lines/{$mine->id}")->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Receiver::Line', false)->where('line.id', $mine->id));
        $this->actingAs($me)->get("/app/lines/{$mine->id}/pay")->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Receiver::Pay', false)->where('line.id', $mine->id)->where('price_micro_per_month', 5_000_000));

        $this->actingAs($me)->get("/app/lines/{$theirs->id}")->assertNotFound();
        $this->actingAs($me)->get("/app/lines/{$theirs->id}/pay")->assertNotFound();
    }

    public function test_pair_and_settings_pages(): void
    {
        $me = User::factory()->create();
        Settings::set('apk_url', 'https://s.bexaplus.com/simping.apk');

        $this->actingAs($me)->get('/app/pair')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Receiver::Pair', false)
            ->where('appUrl', config('app.url'))
            ->where('apkUrl', 'https://s.bexaplus.com/simping.apk'));
        $this->actingAs($me)->get('/app/settings')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Receiver::Settings', false));
    }

    public function test_staff_opening_the_app_go_to_admin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/app')->assertRedirect('/admin');
    }
}
