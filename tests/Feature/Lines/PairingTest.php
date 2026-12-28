<?php

namespace Tests\Feature\Lines;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\PairingCode;
use Modules\Lines\Models\SenderDevice;
use Tests\TestCase;

class PairingTest extends TestCase
{
    use RefreshDatabase;

    private function sims(int $n = 2): array
    {
        return collect(range(0, $n - 1))->map(fn ($i) => ['subscription_id' => 10 + $i, 'slot_index' => $i, 'carrier' => 'Turkcell'])->all();
    }

    private function codeFor(User $user): string
    {
        return $this->actingAs($user)->postJson('/app/api/pairing-codes')->assertCreated()->json('code');
    }

    private function pair(string $code, int $sims = 2)
    {
        auth()->logout();

        return $this->postJson('/api/sender/pair', ['code' => $code, 'device_name' => 'Galaxy A12', 'app_version' => '1.0.0', 'sims' => $this->sims($sims)]);
    }

    public function test_customer_gets_pairing_code(): void
    {
        $res = $this->actingAs(User::factory()->create())->postJson('/app/api/pairing-codes')->assertCreated();
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $res->json('code'));
        $this->assertEqualsWithDelta(now()->addMinutes(10)->timestamp, strtotime($res->json('expires_at')), 5);
    }

    public function test_pair_with_valid_code_returns_token_and_one_line_per_sim(): void
    {
        $user = User::factory()->create();
        $code = $this->codeFor($user);

        $res = $this->pair($code)->assertCreated();

        $this->assertNotEmpty($res->json('token'));
        $this->assertSame([0, 1], array_column($res->json('lines'), 'slot_index'));
        $this->assertSame(2, Line::where('user_id', $user->id)->count());
        $this->assertNotNull(PairingCode::where('code', $code)->first()->used_at);
        $this->assertNotSame($res->json('token'), SenderDevice::first()->token_hash);
    }

    public function test_pair_returns_account_email(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->pair($this->codeFor($user))->assertCreated()->assertJsonPath('account.email', 'owner@example.com');
    }

    public function test_pair_rejects_used_or_expired_code(): void
    {
        $user = User::factory()->create();
        $code = $this->codeFor($user);
        $this->pair($code)->assertCreated();
        $this->pair($code)->assertUnprocessable();

        $expired = $this->codeFor($user);
        PairingCode::where('code', $expired)->update(['expires_at' => now()->subMinute()]);
        $this->pair($expired)->assertUnprocessable();
    }

    public function test_sender_token_authenticates_and_revoked_token_is_401(): void
    {
        $token = $this->pair($this->codeFor(User::factory()->create()))->json('token');

        $this->withToken($token)->putJson('/api/sender/sims', ['sims' => $this->sims()])->assertOk();
        $this->withToken('nope')->putJson('/api/sender/sims', ['sims' => $this->sims()])->assertUnauthorized();

        SenderDevice::query()->update(['revoked_at' => now()]);
        $this->withToken($token)->putJson('/api/sender/sims', ['sims' => $this->sims()])->assertUnauthorized();
    }

    public function test_sims_sync_detaches_missing_sim_and_reattaches_on_return(): void
    {
        $token = $this->pair($this->codeFor(User::factory()->create()))->json('token');

        $this->withToken($token)->putJson('/api/sender/sims', ['sims' => [$this->sims()[0]]])->assertOk();
        $this->assertNotNull(Line::where('subscription_id', 11)->first()->detached_at);

        $this->withToken($token)->putJson('/api/sender/sims', ['sims' => $this->sims()])->assertOk();
        $this->assertNull(Line::where('subscription_id', 11)->first()->detached_at);
        $this->assertSame(2, Line::count());
    }

    public function test_new_lines_are_active_for_12_months_or_the_configured_period(): void
    {
        $this->pair($this->codeFor(User::factory()->create()), 2);
        foreach (Line::all() as $line) {
            $this->assertSame('active', $line->status());
            $this->assertEqualsWithDelta(now()->addMonthsNoOverflow(12)->timestamp, $line->expires_at->timestamp, 5);
        }

        \App\Support\Settings::set('default_months', 0);
        $this->pair($this->codeFor(User::factory()->create()), 1);
        $this->assertSame('expired', Line::latest('id')->first()->status());
    }

    public function test_linking_again_does_not_reactivate_a_suspended_or_expired_customer(): void
    {
        foreach (['suspended_at' => now(), 'expires_at' => now()->subDay()] as $column => $value) {
            $user = User::factory()->create();
            $this->pair($this->codeFor($user), 1);
            Line::where('user_id', $user->id)->update([$column => $value]);

            $this->pair($this->codeFor($user), 1);
            $this->assertNull(Line::where('user_id', $user->id)->latest('id')->first()->expires_at, $column);
        }
    }

    public function test_customer_cannot_see_other_customers_lines(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->pair($this->codeFor($alice));
        $this->pair($this->codeFor($bob), 1);

        $lines = $this->actingAs($bob)->getJson('/app/api/lines')->assertOk()->json('lines');
        $this->assertCount(1, $lines);
        $this->assertSame(['id', 'label', 'phone_number', 'linked', 'subscription_id', 'slot_index', 'carrier', 'status', 'expires_at', 'online', 'last_seen_at', 'key_set_version'], array_keys($lines[0]));
    }
}
