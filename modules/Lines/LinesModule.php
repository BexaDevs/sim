<?php

namespace Modules\Lines;

use App\Support\Modules\Module;
use Illuminate\Routing\Router;
use Modules\Lines\Http\Middleware\AuthenticateSender;

/** Customer lines (one per SIM), the Android sender devices that carry them, and pairing. */
class LinesModule extends Module
{
    public string $id = 'lines';

    public array $label = ['ar' => 'الخطوط', 'en' => 'Lines'];

    public string $icon = 'sim';

    public int $order = 10;

    public ?string $navRoute = 'admin.lines.index';

    public array $permissions = [
        'lines.view' => ['ar' => 'عرض الزبائن والخطوط وحالة الأجهزة', 'en' => 'View customers, lines and device health'],
        'lines.manage' => ['ar' => 'تمديد وإيقاف الخطوط وإلغاء الأجهزة', 'en' => 'Extend and suspend lines, revoke devices'],
    ];

    public function boot(): void
    {
        app(Router::class)->aliasMiddleware('sender', AuthenticateSender::class);
    }
}
