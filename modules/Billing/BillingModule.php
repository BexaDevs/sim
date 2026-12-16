<?php

namespace Modules\Billing;

use App\Support\Modules\Module;
use App\Support\Settings;
use Illuminate\Console\Scheduling\Schedule;
use Modules\Billing\Console\WatchUsdt;
use Modules\Billing\Services\Extender;
use Modules\Lines\Models\Line;
use Modules\Lines\Services\SimSync;

/** Line subscriptions: extensions log, manual activation, vouchers and USDT invoices. */
class BillingModule extends Module
{
    public string $id = 'billing';

    public array $label = ['ar' => 'الاشتراكات', 'en' => 'Billing'];

    public string $icon = 'wallet';

    public int $order = 20;

    public ?string $navRoute = 'admin.billing.vouchers.index';

    public array $navChildren = [['label' => ['ar' => 'المدفوعات', 'en' => 'Payments'], 'route' => 'admin.billing.payments.index', 'icon' => 'coins']];

    public array $permissions = [
        'billing.view' => ['ar' => 'عرض القسائم والفواتير', 'en' => 'View vouchers and invoices'],
        'billing.manage' => ['ar' => 'إنشاء القسائم وتفعيل الخطوط يدويًا', 'en' => 'Create vouchers and activate lines manually'],
    ];

    public array $commands = [WatchUsdt::class];

    public function schedule(Schedule $schedule): void
    {
        $schedule->command('simping:watch-usdt')->everyMinute()->withoutOverlapping(10);
    }

    public function boot(): void
    {
        // Optional free trial for every new line (admin setting trial_days, 0 = none).
        SimSync::onLineCreated('billing.trial', function (Line $line) {
            $days = (int) Settings::get('trial_days', 0);
            if ($days > 0) {
                app(Extender::class)->extendDays($line, $days, 'trial');
            }
        });
    }
}
