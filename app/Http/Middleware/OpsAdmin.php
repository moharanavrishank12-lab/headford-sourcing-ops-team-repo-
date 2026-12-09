<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Logged in, password changed, 2-step login set up and passed for this session. */
class OpsAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if (! $u || ! $u->is_active) {
            auth()->logout();

            return redirect()->route('login');
        }
        if ($u->must_change_password && ! $request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit');
        }
        if (! $u->must_change_password && ! $u->hasTwoFactor() && ! $request->routeIs('2fa.setup', '2fa.confirm', 'password.*', 'logout')) {
            return redirect()->route('2fa.setup');
        }
        if ($u->hasTwoFactor() && ! $request->session()->get('2fa.passed') && ! $request->routeIs('2fa.challenge*', 'logout')) {
            return redirect()->route('2fa.challenge');
        }

        return $next($request);
    }
}
