<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** GET /download/simping.apk: the signed Android sender installed by simping:pull-apk. */
class ApkDownloadController
{
    public function __invoke(): BinaryFileResponse
    {
        $path = storage_path('app/apk/simping.apk');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'simping.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
