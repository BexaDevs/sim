<?php

namespace Modules\Billing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Billing\Models\Voucher;
use Modules\Billing\Services\VoucherService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoucherController
{
    public function index(Request $request): Response
    {
        $batch = $request->query('batch');
        $batches = Voucher::query()->select('batch', 'months', DB::raw('count(*) as total'), DB::raw('count(redeemed_at) as redeemed'), DB::raw('max(created_at) as created_at'))
            ->groupBy('batch', 'months')->orderByDesc(DB::raw('max(created_at)'))->limit(100)->get();

        $vouchers = Voucher::query()->with('redeemer:id,email')
            ->when($batch, fn ($q, $b) => $q->where('batch', $b))
            ->orderByDesc('id')->paginate(50)->withQueryString()
            ->through(fn (Voucher $v) => [
                'id' => $v->id, 'code' => Voucher::format($v->code), 'months' => $v->months, 'batch' => $v->batch,
                'redeemed_at' => $v->redeemed_at?->toIso8601String(), 'redeemed_by' => $v->redeemer?->email, 'line_id' => $v->line_id,
            ]);

        return Inertia::render('Billing::Vouchers', ['batches' => $batches, 'vouchers' => $vouchers, 'filters' => ['batch' => $batch]]);
    }

    public function store(Request $request, VoucherService $service): RedirectResponse
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:500'],
            'months' => ['required', 'integer', 'min:1', 'max:12'],
            'batch' => ['required', 'string', 'max:64', 'regex:/^[\w\-]+$/'],
        ]);
        $service->generate($data['count'], $data['months'], $data['batch'], $request->user());

        return redirect('/admin/billing/vouchers?batch='.urlencode($data['batch']))->with('success', __('admin.saved'));
    }

    public function export(Request $request, VoucherService $service): StreamedResponse
    {
        $data = $request->validate(['batch' => ['required', 'string', 'max:64']]);

        return $service->exportCsv($data['batch']);
    }
}
