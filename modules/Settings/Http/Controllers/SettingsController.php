<?php

namespace Modules\Settings\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The SimPing section: prices, wallet, alert thresholds, sender app version. Secrets are never sent back to the page. */
class SettingsController
{
    private const INTS = [
        'default_max_receivers' => [1, 20, 3], 'offline_minutes' => [5, 1440, 30], 'battery_alert_percent' => [1, 99, 15],
        'reminder_days' => [1, 30, 3], 'invoice_minutes' => [10, 1440, 60], 'trial_days' => [0, 60, 0],
    ];

    public const SIDEBAR_DEFAULT = '#0f172a';

    public function index(): Response
    {
        $ints = [];
        foreach (self::INTS as $key => [, , $default]) {
            $ints[$key] = (int) Settings::get($key, $default);
        }
        $price = (int) Settings::get('price_micro_per_month', 0);

        return Inertia::render('Settings::Index', ['values' => [
            ...$ints,
            'price_usdt_per_month' => $price > 0 ? rtrim(rtrim(sprintf('%d.%06d', intdiv($price, 1_000_000), $price % 1_000_000), '0'), '.') : '',
            'usdt_address' => (string) Settings::get('usdt_address', ''),
            'trongrid_api_key_set' => (bool) Settings::get('trongrid_api_key'),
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
            'price_usdt_per_month' => ['nullable', 'regex:/^\d{1,6}(\.\d{1,6})?$/'],
            'usdt_address' => ['nullable', 'regex:/^T[1-9A-HJ-NP-Za-km-z]{33}$/'],
            'trongrid_api_key' => ['nullable', 'string', 'max:100'],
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
        if (filled($data['price_usdt_per_month'] ?? null)) {
            [$whole, $frac] = array_pad(explode('.', $data['price_usdt_per_month']), 2, '');
            Settings::set('price_micro_per_month', (int) $whole * 1_000_000 + (int) str_pad($frac, 6, '0'));
        }
        foreach (['usdt_address', 'latest_app_version', 'apk_url', 'vapid_contact'] as $key) {
            Settings::set($key, $data[$key] ?? null);
        }
        if (filled($data['sidebar_color'] ?? null)) {
            Settings::set('sidebar_color', strtolower($data['sidebar_color']));
        }
        if (filled($data['trongrid_api_key'] ?? null)) {
            Settings::set('trongrid_api_key', $data['trongrid_api_key'], secret: true);
        }

        return back()->with('success', __('admin.saved'));
    }
}
