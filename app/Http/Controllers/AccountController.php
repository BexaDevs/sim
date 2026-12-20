<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/** Privacy policy and self-service account deletion (Google Play User Data policy). */
class AccountController extends Controller
{
    public function privacy(): InertiaResponse
    {
        return Inertia::render('Legal/Privacy');
    }

    public function deletionInfo(): InertiaResponse
    {
        return Inertia::render('Legal/DeleteAccount');
    }

    /** Deletes the signed-in customer with everything tied to them (lines, devices, messages cascade). */
    public function destroy(Request $request): Response
    {
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        $request->validate(['password' => ['required', 'string', 'max:200']]);
        if (! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => __('account.wrong_password')]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $user->delete();

        return response()->noContent();
    }
}
