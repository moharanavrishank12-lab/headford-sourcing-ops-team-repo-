<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        // Each door has its own counter.
        RateLimiter::for('login', fn (Request $r) => [Limit::perMinute(5)->by('login|' . $r->ip()), Limit::perMinute(5)->by('login|' . strtolower((string) $r->input('email')))]);
        RateLimiter::for('twofactor', fn (Request $r) => Limit::perMinute(6)->by('2fa|' . $r->ip()));
        RateLimiter::for('teamapi', fn (Request $r) => Limit::perMinute(120)->by('teamapi|' . $r->ip()));
        RateLimiter::for('deploy', fn (Request $r) => Limit::perMinute(10)->by('deploy|' . $r->ip()));
    }
}
