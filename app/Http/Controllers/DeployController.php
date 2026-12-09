<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/** Called by the GitHub "Deploy" workflow after it uploads files: database changes, first admin, caches. */
class DeployController extends Controller
{
    public static function token(): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return hash_hmac('sha256', 'headford-deploy-finish', $key);
    }

    public function finish(Request $request)
    {
        abort_unless(hash_equals(self::token(), (string) $request->header('X-Deploy-Token')), 404);
        try {
            Artisan::call('migrate', ['--force' => true]);
            $out = trim(Artisan::output());
            $first = User::count() === 0;
            if ($first) {
                User::create(['name' => 'Jiten', 'email' => strtolower(config('ops.admin_email')), 'password' => 'ChangeMe@123', 'must_change_password' => true]);
            }
            foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $c) {
                Artisan::call($c);
            }

            return response()->json(['ok' => true, 'first_install' => $first, 'migrate' => $out]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => get_class($e) . ': ' . preg_replace('/(password|pwd)[^,;)]*/i', '$1=***', $e->getMessage()),
                'where' => basename($e->getFile()) . ':' . $e->getLine()], 500);
        }
    }
}
