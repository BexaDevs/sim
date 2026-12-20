<?php

namespace Modules\Receiver\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Lines\Models\Line;

class AppController
{
    public function home(Request $request): Response|RedirectResponse
    {
        if ($request->user()->isStaff()) {
            return redirect('/admin');
        }
        $lines = Line::query()->with('sender')->where('user_id', $request->user()->id)
            ->orderByRaw('detached_at is not null')->orderBy('id')->get();

        return Inertia::render('Receiver::Home', ['lines' => $lines->map->toDTO()->values()]);
    }

    public function line(Request $request, int $line): Response
    {
        return Inertia::render('Receiver::Line', ['line' => $this->own($request, $line)->toDTO()]);
    }

    public function pay(Request $request, int $line): Response
    {
        return Inertia::render('Receiver::Pay', [
            'line' => $this->own($request, $line)->toDTO(),
            'price_micro_per_month' => (int) Settings::get('price_micro_per_month', 0),
        ]);
    }

    public function pair(): Response
    {
        return Inertia::render('Receiver::Pair', [
            'appUrl' => config('app.url'),
            'apkUrl' => Settings::get('apk_url'),
        ]);
    }

    /** Setup guide shown after sign-up: links to open the app on the iPhone and to download the sender app. */
    public function guide(Request $request): Response
    {
        $base = rtrim((string) config('app.url'), '/');

        return Inertia::render('Receiver::Guide', [
            'iphoneUrl' => $base.'/app',
            'apkUrl' => Settings::get('apk_url') ?: $base.'/download/simping.apk',
            'welcome' => $request->boolean('welcome'),
        ]);
    }

    public function settings(): Response
    {
        return Inertia::render('Receiver::Settings');
    }

    private function own(Request $request, int $id): Line
    {
        return Line::query()->with('sender')->where('user_id', $request->user()->id)->findOrFail($id);
    }
}
