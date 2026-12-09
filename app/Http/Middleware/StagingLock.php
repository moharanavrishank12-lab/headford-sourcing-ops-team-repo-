<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Test copy: the whole app asks for user "headford" + STAGING_PASSWORD. Machine doors check their own secret. */
class StagingLock
{
    public function handle(Request $request, Closure $next)
    {
        $pass = (string) config('ops.staging_password');
        if ($pass === '' || $request->is('up') || $request->is('api/teams/*') || $request->is('deploy/finish')) {
            return $next($request);
        }
        if (! (hash_equals('headford', (string) $request->getUser()) && hash_equals($pass, (string) $request->getPassword()))) {
            return response('Login needed.', 401, ['WWW-Authenticate' => 'Basic realm="HeadFord Ops test", charset="UTF-8"']);
        }

        return $next($request);
    }
}
