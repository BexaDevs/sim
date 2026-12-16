<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Modules\Billing\Models\UsdtInvoice;
use Modules\Billing\Models\UsdtTransfer;
use Modules\Billing\Services\InvoiceService;
use Modules\Billing\Services\TronGridClient;
use Modules\Billing\Services\UsdtMatcher;
use Modules\Lines\Models\Line;
use Tests\Support\MakesLines;
use Tests\TestCase;

class UsdtTest extends TestCase
{
    use MakesLines, RefreshDatabase;

    private const WALLET = 'TVqTEPUPiTxhzaSnD9xXEvarUQooLibkXM';

    private const BLOCK = '2026-12-17 10:00:00';

    private User $user;

    private Line $line;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('usdt_address', self::WALLET);
        Settings::set('price_micro_per_month', 10_000_000);
        Settings::set('trongrid_api_key', 'test-key');
        $this->user = User::factory()->create();
        $this->line = $this->makeLine($this->user, attrs: ['expires_at' => null]);
    }

    private function invoiceAt(string $createdAt, int $amountMicro = 10_003_700): UsdtInvoice
    {
        Carbon::setTestNow($createdAt);
        $invoice = app(InvoiceService::class)->create($this->line, 1, $this->user);
        $invoice->forceFill(['amount_micro' => $amountMicro])->save();
        Carbon::setTestNow();

        return $invoice;
    }

    private function transfer(int $amount = 10_003_700, string $txid = 'tx1', string $at = self::BLOCK): array
    {
        return ['txid' => $txid, 'from' => 'TUoHaVjx7n5xz8LwPRDckgFrDWhMhuSuJM', 'amount_micro' => $amount, 'block_timestamp_ms' => Carbon::parse($at)->getTimestampMs()];
    }

    private function fakeTronGrid(): void
    {
        Http::fake(['api.trongrid.io/*' => Http::response(file_get_contents(base_path('tests/Fixtures/trongrid_trc20.json')), 200)]);
    }

    public function test_invoice_amount_is_unique_among_pending(): void
    {
        $amounts = collect(range(1, 60))->map(fn () => app(InvoiceService::class)->create($this->line, 2, $this->user)->amount_micro);

        $this->assertCount(60, $amounts->unique());
        $amounts->each(function ($a) {
            $this->assertGreaterThan(20_000_000, $a);
            $this->assertLessThan(20_000_000 + 10_000 * 100, $a);
            $this->assertSame(0, $a % 100);
        });

        $res = $this->actingAs($this->user)->postJson("/app/api/lines/{$this->line->id}/invoices", ['months' => 3])->assertCreated();
        $this->assertSame(['id', 'line_id', 'months', 'address', 'amount', 'status', 'expires_at', 'paid_at'], array_keys($res->json()));
        $this->assertSame(self::WALLET, $res->json('address'));
        $this->assertMatchesRegularExpression('/^30\.\d{6}$/', $res->json('amount'));
        $this->assertEqualsWithDelta(now()->addMinutes(60)->timestamp, strtotime($res->json('expires_at')), 5);

        $this->actingAs(User::factory()->create())->getJson('/app/api/invoices/'.$res->json('id'))->assertForbidden();
        $this->actingAs($this->user)->getJson('/app/api/invoices/'.$res->json('id'))->assertOk()->assertJson(['status' => 'pending']);
    }

    public function test_invoice_needs_wallet_configured(): void
    {
        Settings::set('usdt_address', null);
        $this->actingAs($this->user)->postJson("/app/api/lines/{$this->line->id}/invoices", ['months' => 1])->assertUnprocessable();
        $other = $this->makeLine(User::factory()->create());
        Settings::set('usdt_address', self::WALLET);
        $this->actingAs($this->user)->postJson("/app/api/lines/{$other->id}/invoices", ['months' => 1])->assertForbidden();
    }

    public function test_exact_payment_marks_invoice_paid_and_extends_line(): void
    {
        $invoice = $this->invoiceAt('2026-12-17 09:30:00');
        $this->fakeTronGrid();
        Carbon::setTestNow('2026-12-17 10:05:00');

        $this->artisan('simping:watch-usdt')->assertSuccessful();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('aa11000000000000000000000000000000000000000000000000000000000001', $invoice->txid);
        $this->assertSame('active', $this->line->fresh()->status());
        $this->assertSame('matched', UsdtTransfer::find($invoice->txid)->status);
        Http::assertSent(fn ($r) => $r->hasHeader('TRON-PRO-API-KEY', 'test-key')
            && str_contains($r->url(), '/v1/accounts/'.self::WALLET.'/transactions/trc20')
            && $r['only_to'] === 'true' && $r['only_confirmed'] === 'true'
            && $r['contract_address'] === TronGridClient::USDT_CONTRACT && $r['limit'] === '200');
    }

    public function test_same_txid_twice_credits_once(): void
    {
        $this->invoiceAt('2026-12-17 09:30:00');
        app(UsdtMatcher::class)->process($this->transfer());
        $after = $this->line->fresh()->expires_at;
        app(UsdtMatcher::class)->process($this->transfer());

        $this->assertEquals($after, $this->line->fresh()->expires_at);
        $this->assertSame(1, UsdtTransfer::count());
        $this->assertSame(1, \Modules\Billing\Models\LineExtension::count());
    }

    public function test_wrong_amount_goes_to_review_no_credit(): void
    {
        $invoice = $this->invoiceAt('2026-12-17 09:30:00');
        app(UsdtMatcher::class)->process($this->transfer(10_003_600));

        $this->assertSame(['review', 'no_invoice'], [UsdtTransfer::first()->status, UsdtTransfer::first()->review_reason]);
        $this->assertSame('pending', $invoice->fresh()->status);
        $this->assertNull($this->line->fresh()->expires_at);
    }

    public function test_late_payment_goes_to_review_reason_late(): void
    {
        $invoice = $this->invoiceAt('2026-12-17 08:00:00');
        app(UsdtMatcher::class)->process($this->transfer());

        $this->assertSame(['review', 'late'], [UsdtTransfer::first()->status, UsdtTransfer::first()->review_reason]);
        $this->assertSame($invoice->id, UsdtTransfer::first()->invoice_id);
        $this->assertNull($this->line->fresh()->expires_at);
    }

    public function test_foreign_token_contract_is_ignored(): void
    {
        $this->fakeTronGrid();
        $items = app(TronGridClient::class)->incoming(self::WALLET, 0);

        $this->assertSame(['aa11000000000000000000000000000000000000000000000000000000000001'], array_column($items, 'txid'));
        $this->assertSame(10_003_700, $items[0]['amount_micro']);
        $this->assertSame(1797501600000, $items[0]['block_timestamp_ms']);
    }

    public function test_watch_advances_cursor_and_expires_old_invoices(): void
    {
        $old = $this->invoiceAt('2026-12-17 07:00:00', 10_000_500);
        $this->fakeTronGrid();
        Carbon::setTestNow('2026-12-17 10:05:00');

        $this->artisan('simping:watch-usdt')->assertSuccessful();

        $this->assertSame('expired', $old->fresh()->status);
        $this->assertSame(1797501600000, (int) Settings::get('usdt_cursor_ms'));
        Http::assertSent(fn ($r) => $r['min_timestamp'] === (string) Carbon::parse('2026-12-17 09:05:00')->getTimestampMs());

        $this->artisan('simping:watch-usdt')->assertSuccessful();
        Http::assertSent(fn ($r) => $r['min_timestamp'] === '1797501600000');
        $this->assertSame(1, UsdtTransfer::count());
    }
}
