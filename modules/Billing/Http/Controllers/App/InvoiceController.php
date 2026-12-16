<?php

namespace Modules\Billing\Http\Controllers\App;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Billing\Models\UsdtInvoice;
use Modules\Billing\Services\InvoiceService;
use Modules\Lines\Models\Line;

class InvoiceController
{
    public function store(Request $request, Line $line, InvoiceService $invoices): JsonResponse
    {
        abort_unless($line->user_id === $request->user()->id, 403);
        $data = $request->validate(['months' => ['required', 'integer', 'min:1', 'max:12']]);

        return response()->json($invoices->create($line, $data['months'], $request->user())->toDTO(), 201);
    }

    public function show(Request $request, UsdtInvoice $invoice): JsonResponse
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);

        return response()->json($invoice->toDTO());
    }
}
