<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $locale = Localization::resolve($request);
        $user = $request->user();

        return [
            ...parent::share($request),
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            'languages' => Localization::LANGUAGES,
            't' => fn () => Localization::dictionary($locale),
            'auth' => fn () => $user ? [
                'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
                'staff' => $user->isStaff(),
                'permissions' => $user->isStaff() ? $user->getAllPermissions()->pluck('name') : [],
                'superAdmin' => $user->hasRole('super-admin'),
            ] : null,
            'nav' => fn () => $user?->isStaff() ? $this->nav($user) : [],
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')],
            'theme' => fn () => $user?->isStaff() ? ['sidebar' => $this->sidebarColor()] : null,
            'vapidPublicKey' => fn () => \App\Support\Settings::get('vapid_public'),
        ];
    }

    /** Admin sidebar colour; re-checked here so a bad stored value can never reach the page style. */
    private function sidebarColor(): string
    {
        $c = (string) \App\Support\Settings::get('sidebar_color', '#0f172a');

        return preg_match('/^#[0-9a-f]{6}$/', $c) ? $c : '#0f172a';
    }

    /** Sidebar entries for modules the user can see. */
    private function nav($user): array
    {
        $out = [];
        foreach (app(ModuleRegistry::class)->all() as $module) {
            if (! $module->navRoute || ! \Illuminate\Support\Facades\Route::has($module->navRoute) || ($module->id !== 'dashboard' && ! $user->can($module->viewPermission()))) {
                continue;
            }
            $out[] = ['id' => $module->id, 'label' => $module->label, 'icon' => $module->icon, 'href' => route($module->navRoute, absolute: false)];
            foreach ($module->navChildren as $i => $child) {
                if (\Illuminate\Support\Facades\Route::has($child['route']) && $user->can($child['permission'] ?? $module->viewPermission())) {
                    $out[] = ['id' => $module->id.'.'.$i, 'label' => $child['label'], 'icon' => $child['icon'] ?? $module->icon, 'href' => route($child['route'], absolute: false)];
                }
            }
        }

        return $out;
    }
}
