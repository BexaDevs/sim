<?php

namespace Modules\Billing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Billing\Models\UsdtInvoice;
use Modules\Billing\Models\UsdtTransfer;
use Modules\Billing\Services\UsdtMatcher;
use Modules\Lines\Models\Line;

class PaymentController
{
    public function index(): Response
    {
        $invoices = UsdtInvoice::query()->with('user:id,email')->orderByDesc('id')->paginate(25, pageName: 'invoices')
            ->through(fn (UsdtInvoice $i) => [
                'id' => $i->id, 'user' => $i->user?->email, 'line_id' => $i->line_id, 'months' => $i->months,
                'amount' => UsdtInvoice::formatMicro($i->amount_micro), 'status' => $i->status, 'txid' => $i->txid,
                'created_at' => $i->created_at?->toIso8601String(), 'expires_at' => $i->expires_at->toIso8601String(),
            ]);

        $transfers = UsdtTransfer::query()->orderByRaw("case when status = 'review' then 0 else 1 end")->orderByDesc('block_timestamp')
            ->paginate(25, pageName: 'transfers')
            ->through(fn (UsdtTransfer $t) => [
                'txid' => $t->txid, 'from' => $t->from_address, 'amount' => UsdtInvoice::formatMicro($t->amount_micro),
                'status' => $t->status, 'review_reason' => $t->review_reason, 'invoice_id' => $t->invoice_id,
                'block_timestamp' => $t->block_timestamp->toIso8601String(),
            ]);

        return Inertia::render('Billing::Payments', ['invoices' => $invoices, 'transfers' => $transfers]);
    }

    public function resolve(Request $request, UsdtTransfer $transfer, UsdtMatcher $matcher): RedirectResponse
    {
        $data = $request->validate(['line_id' => ['required', 'integer', 'exists:lines,id'], 'months' => ['required', 'integer', 'min:1', 'max:24']]);
        $matcher->resolve($transfer, Line::query()->findOrFail($data['line_id']), $data['months'], $request->user());

        return back()->with('success', __('admin.saved'));
    }
}
