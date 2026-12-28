<?php

namespace Modules\Settings\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Lines\Services\AutoActivation;

/** The SimPing section: activation period, alert thresholds, sender app version. */
class SettingsController
{
    private const INTS = [
        'default_max_receivers' => [1, 20, 3], 'offline_minutes' => [5, 1440, 30], 'battery_alert_percent' => [1, 99, 15],
        'reminder_days' => [1, 30, 3], 'default_months' => [0, 60, AutoActivation::DEFAULT_MONTHS],
    ];

    public const SIDEBAR_DEFAULT = '#0f172a';

    public function index(): Response
    {
        $ints = [];
        foreach (self::INTS as $key => [, , $default]) {
            $ints[$key] = (int) Settings::get($key, $default);
        }

        return Inertia::render('Settings::Index', ['values' => [
            ...$ints,
            'latest_app_version' => (string) Settings::get('latest_app_version', ''),
            'apk_url' => (string) Settings::get('apk_url', ''),
            'vapid_contact' => (string) Settings::get('vapid_contact', ''),
            'vapid_public' => Settings::get('vapid_public'),
            'sidebar_color' => (string) Settings::get('sidebar_color', self::SIDEBAR_DEFAULT),
        ]]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'latest_app_version' => ['nullable', 'string', 'max:32'],
            'apk_url' => ['nullable', 'url', 'starts_with:https://', 'max:255'],
            'vapid_contact' => ['nullable', 'email', 'max:255'],
            // Strict hex only: the value is written into the page's style.
            'sidebar_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
        foreach (self::INTS as $key => [$min, $max]) {
            $rules[$key] = ['required', 'integer', "min:{$min}", "max:{$max}"];
        }
        $data = $request->validate($rules);

        foreach (array_keys(self::INTS) as $key) {
            Settings::set($key, (int) $data[$key]);
        }
        foreach (['latest_app_version', 'apk_url', 'vapid_contact'] as $key) {
            Settings::set($key, $data[$key] ?? null);
        }
        if (filled($data['sidebar_color'] ?? null)) {
            Settings::set('sidebar_color', strtolower($data['sidebar_color']));
        }

        return back()->with('success', __('admin.saved'));
    }
}
