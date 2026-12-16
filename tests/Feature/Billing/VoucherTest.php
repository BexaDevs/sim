<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Billing\Models\Voucher;
use Modules\Billing\Services\VoucherService;
use Tests\Support\MakesLines;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private function voucher(int $months = 1): Voucher
    {
        return app(VoucherService::class)->generate(1, $months, 'test', User::factory()->create())->first();
    }

    public function test_generate_creates_unique_codes(): void
    {
        $codes = app(VoucherService::class)->generate(200, 1, 'b1', User::factory()->create())->pluck('code');

        $this->assertCount(200, $codes->unique());
        $codes->each(fn ($c) => $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{12}$/', $c));
        $this->assertSame('ABCD-EFGH-JKLM', Voucher::format('ABCDEFGHJKLM'));
    }

    public function test_voucher_redeem_extends_line_and_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $line = $this->makeLine($user, attrs: ['expires_at' => null]);
        $v = $this->voucher(2);

        $res = $this->actingAs($user)->postJson('/app/api/vouchers/redeem', ['code' => $v->code, 'line_id' => $line->id])->assertOk();

        $this->assertSame('active', $res->json('line.status'));
        $this->assertEqualsWithDelta(now()->addMonthsNoOverflow(2)->timestamp, $line->fresh()->expires_at->timestamp, 5);
        $this->assertSame([$user->id, $line->id], [$v->fresh()->redeemed_by, $v->fresh()->line_id]);

        $this->postJson('/app/api/vouchers/redeem', ['code' => $v->code, 'line_id' => $line->id])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_voucher_code_normalisation_accepts_dashes_and_lowercase(): void
    {
        $user = User::factory()->create();
        $line = $this->makeLine($user);
        $v = $this->voucher();

        $typed = ' '.strtolower(Voucher::format($v->code)).' ';
        $this->actingAs($user)->postJson('/app/api/vouchers/redeem', ['code' => $typed, 'line_id' => $line->id])->assertOk();
        $this->assertNotNull($v->fresh()->redeemed_at);
    }

    public function test_cannot_redeem_onto_another_users_line(): void
    {
        $user = User::factory()->create();
        $other = $this->makeLine(User::factory()->create());
        $v = $this->voucher();

        $this->actingAs($user)->postJson('/app/api/vouchers/redeem', ['code' => $v->code, 'line_id' => $other->id])->assertUnprocessable();
        $this->assertNull($v->fresh()->redeemed_at);
    }

    public function test_unknown_code_is_422(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/app/api/vouchers/redeem', ['code' => 'NOPE-NOPE-NOPE', 'line_id' => $this->makeLine($user)->id])->assertUnprocessable();
    }

    public function test_export_csv_lists_batch_codes(): void
    {
        $vs = app(VoucherService::class)->generate(3, 1, 'shop-a', User::factory()->create());
        app(VoucherService::class)->generate(1, 1, 'shop-b', User::factory()->create());

        ob_start();
        app(VoucherService::class)->exportCsv('shop-a')->sendContent();
        $out = ob_get_clean();

        $this->assertSame(4, count(array_filter(explode("\n", trim($out)))));
        $vs->each(fn ($v) => $this->assertStringContainsString(Voucher::format($v->code), $out));
    }
}
