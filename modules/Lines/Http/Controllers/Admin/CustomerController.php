<?php

namespace Modules\Lines\Http\Controllers\Admin;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Lines\Models\Line;
use Modules\Lines\Models\PairingCode;
use Modules\Lines\Services\AutoActivation;
use Modules\Lines\Services\LineReservation;

class CustomerController
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $customers = User::query()
            ->whereDoesntHave('roles')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('email', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%")
                ->orWhereHas('lines', fn ($l) => $l->where('phone_number', 'like', "%{$q}%"))))
            ->withCount('lines')
            ->orderByDesc('id')->paginate(25)->withQueryString()
            ->through(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->loginName(), 'lines_count' => $u->lines_count, 'created_at' => $u->created_at?->toIso8601String()]);

        return Inertia::render('Lines::Customers', ['customers' => $customers, 'filters' => ['q' => $q], 'defaultMonths' => self::defaultMonths()]);
    }

    public function show(User $user): Response
    {
        $lines = Line::query()->with('sender')->where('user_id', $user->id)->orderBy('id')->get();

        return Inertia::render('Lines::CustomerShow', [
            'customer' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->loginName(), 'created_at' => $user->created_at?->toIso8601String()],
            'lines' => $lines->map(fn ($l) => AdminLineData::row($l))->values(),
            // Shown once, right after the account is made or its password reset; only the hash is kept.
            'credentials' => session('credentials'),
            'appUrl' => rtrim((string) config('app.url'), '/'),
            'defaultMonths' => self::defaultMonths(),
        ]);
    }

    /** One step: account, number and active subscription. Without an email the customer signs in with the number. */
    public function store(Request $request, LineReservation $lines): RedirectResponse
    {
        $request->merge(['phone_number' => LineReservation::normalizePhone($request->input('phone_number'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email', User::notPhoneLogin()],
            ...self::lineRules(),
        ]);
        $email = $data['email'] ?? User::phoneLogin($data['phone_number']);
        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['phone_number' => __('customers.number_taken')]);
        }

        $password = self::newPassword();
        $user = DB::transaction(function () use ($data, $email, $password, $lines, $request) {
            $user = User::query()->create(['name' => $data['name'], 'email' => $email, 'password' => $password]);
            $lines->reserve($user, $data['phone_number'], (int) $data['months'], $request->user());

            return $user;
        });

        return redirect("/admin/customers/{$user->id}")->with('success', __('admin.saved'))
            ->with('credentials', ['login' => $user->loginName(), 'password' => $password]);
    }

    public function addLine(Request $request, User $user, LineReservation $lines): RedirectResponse
    {
        self::customersOnly($user);
        $request->merge(['phone_number' => LineReservation::normalizePhone($request->input('phone_number'))]);
        $data = $request->validate(self::lineRules());
        $lines->reserve($user, $data['phone_number'], (int) $data['months'], $request->user());

        return back()->with('success', __('admin.saved'));
    }

    public function resetPassword(User $user): RedirectResponse
    {
        self::customersOnly($user);
        $password = self::newPassword();
        $user->forceFill(['password' => $password, 'remember_token' => null])->save();

        return back()->with('success', __('admin.saved'))->with('credentials', ['login' => $user->loginName(), 'password' => $password]);
    }

    /** Lets the admin link the customer's Android phone without signing in as the customer. */
    public function pairingCode(User $user): JsonResponse
    {
        self::customersOnly($user);

        return response()->json(PairingCode::issueFor($user), 201);
    }

    private static function lineRules(): array
    {
        return [
            'phone_number' => ['required', 'regex:/^\+?\d{6,15}$/', Rule::unique('lines', 'phone_number')],
            'months' => ['required', 'integer', 'min:1', 'max:60'],
        ];
    }

    private static function defaultMonths(): int
    {
        return (int) Settings::get('default_months', AutoActivation::DEFAULT_MONTHS) ?: AutoActivation::DEFAULT_MONTHS;
    }

    /** These actions must never reach a staff account (e.g. resetting a super-admin's password). */
    private static function customersOnly(User $user): void
    {
        abort_if($user->isStaff(), 403);
    }

    /** 10 characters without look-alikes: easy to read out, about 49 bits. */
    private static function newPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 10; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $out;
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
