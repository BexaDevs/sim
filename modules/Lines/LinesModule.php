<?php

namespace Modules\Lines;

use App\Support\Modules\Module;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Modules\Lines\Console\CheckSenders;
use Modules\Lines\Console\RemindExpiring;
use Modules\Lines\Http\Middleware\AuthenticateSender;
use Modules\Lines\Models\Line;
use Modules\Lines\Services\AutoActivation;
use Modules\Lines\Services\SimSync;

/** Customer lines (one per SIM), the Android sender devices that carry them, and pairing. */
class LinesModule extends Module
{
    public string $id = 'lines';

    public array $label = ['ar' => 'الخطوط', 'en' => 'Lines'];

    public string $icon = 'sim';

    public int $order = 10;

    public ?string $navRoute = 'admin.lines.index';

    public array $navChildren = [['label' => ['ar' => 'الزبائن', 'en' => 'Customers'], 'route' => 'admin.lines.customers.index', 'icon' => 'users']];

    public array $permissions = [
        'lines.view' => ['ar' => 'عرض الزبائن والخطوط وحالة الأجهزة', 'en' => 'View customers, lines and device health'],
        'lines.manage' => ['ar' => 'إضافة زبائن وأرقام، تفعيل وإيقاف الخطوط وإلغاء الأجهزة', 'en' => 'Add customers and numbers, activate and suspend lines, revoke devices'],
    ];

    public array $commands = [CheckSenders::class, RemindExpiring::class];

    public function schedule(Schedule $schedule): void
    {
        $schedule->command('simping:check-senders')->everyMinute()->withoutOverlapping(5);
        $schedule->command('simping:remind-expiring')->hourly()->withoutOverlapping(30);
    }

    public function boot(): void
    {
        app(Router::class)->aliasMiddleware('sender', AuthenticateSender::class);
        SimSync::onLineCreated('lines.activate', fn (Line $line) => app(AutoActivation::class)->activate($line));
    }
}
