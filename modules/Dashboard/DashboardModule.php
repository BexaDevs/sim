<?php

namespace Modules\Dashboard;

use App\Support\Modules\Module;

/** Admin home: counts and delivery health (filled in Task 9). */
class DashboardModule extends Module
{
    public string $id = 'dashboard';

    public array $label = ['ar' => 'لوحة التحكم', 'en' => 'Dashboard'];

    public string $icon = 'gauge';

    public int $order = 1;

    public ?string $navRoute = 'admin.dashboard';
}
