<?php

namespace Modules\Lines\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Lines\Models\Line;

class CustomerController
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $customers = User::query()
            ->whereDoesntHave('roles')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('email', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%")))
            ->withCount('lines')
            ->orderByDesc('id')->paginate(25)->withQueryString()
            ->through(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'lines_count' => $u->lines_count, 'created_at' => $u->created_at?->toIso8601String()]);

        return Inertia::render('Lines::Customers', ['customers' => $customers, 'filters' => ['q' => $q]]);
    }

    public function show(User $user): Response
    {
        $lines = Line::query()->with('sender')->where('user_id', $user->id)->orderBy('id')->get();

        return Inertia::render('Lines::CustomerShow', [
            'customer' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'created_at' => $user->created_at?->toIso8601String()],
            'lines' => $lines->map(fn ($l) => AdminLineData::row($l))->values(),
        ]);
    }

    public function suspend(User $user): RedirectResponse
    {
        Line::query()->where('user_id', $user->id)->whereNull('suspended_at')->update(['suspended_at' => now()]);

        return back()->with('success', __('admin.saved'));
    }

    public function unsuspend(User $user): RedirectResponse
    {
        Line::query()->where('user_id', $user->id)->update(['suspended_at' => null]);

        return back()->with('success', __('admin.saved'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isStaff() || $user->is($request->user())) {
            throw ValidationException::withMessages(['user' => __('admin.cannot_delete_staff')]);
        }
        $user->delete();

        return redirect('/admin/customers')->with('success', __('admin.deleted'));
    }
}
