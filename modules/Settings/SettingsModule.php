<?php

namespace Modules\Settings;

use App\Support\Modules\Module;

class SettingsModule extends Module
{
    public string $id = 'settings';

    public array $label = ['ar' => 'الإعدادات', 'en' => 'Settings'];

    public string $icon = 'settings';

    public int $order = 90;

    public ?string $navRoute = 'admin.settings.index';

    public array $permissions = [
        'settings.view' => ['ar' => 'عرض الإعدادات', 'en' => 'View settings'],
        'settings.manage' => ['ar' => 'تعديل الإعدادات', 'en' => 'Change settings'],
    ];
}
