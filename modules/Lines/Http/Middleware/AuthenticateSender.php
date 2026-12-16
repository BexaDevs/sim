<?php

namespace Modules\Lines\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Lines\Models\SenderDevice;
use Symfony\Component\HttpFoundation\Response;

/** Bearer-token auth for the Android sender. Puts the SenderDevice on $request->attributes['sender']. */
class AuthenticateSender
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $device = $token ? SenderDevice::query()->where('token_hash', SenderDevice::hashToken($token))->whereNull('revoked_at')->first() : null;

        if (! $device) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $device->forceFill(['last_seen_at' => now()])->save();
        $request->attributes->set('sender', $device);

        return $next($request);
    }
}
