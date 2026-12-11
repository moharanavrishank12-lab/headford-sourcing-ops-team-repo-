<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only connection between HeadFord Ops and the website: HTTPS + the website's secret token.
 * Ops can read the website's daily numbers, send a guide as a BLOG DRAFT and send a Factory Scout find
 * as a hidden PENDING factory listing (Jiten verifies and approves it on the website). Nothing else.
 */
class WebsiteLink
{
    public static function configured(): bool
    {
        return config('ops.website_url') !== '' && strlen((string) config('ops.website_token')) >= 32;
    }

    public static function numbers(): ?array
    {
        if (! self::configured()) {
            return null;
        }

        // A website that is down is shown on the dashboard, not treated as an error here; retried after 2 minutes.
        if (Cache::has('website.down')) {
            return null;
        }

        return Cache::remember('website.numbers', 600, function () {
            try {
                $r = Http::withToken(config('ops.website_token'))->acceptJson()->timeout(15)->get(config('ops.website_url') . '/team-report');
                if ($r->successful()) {
                    return $r->json();
                }
                Log::warning('Website numbers: HTTP ' . $r->status());
            } catch (\Throwable $e) {
                Log::warning('Website numbers: ' . $e->getMessage());
            }
            Cache::put('website.down', true, 120);

            return null;
        }) ?: null;
    }

    /** Returns [ok, message or admin link]. */
    public static function sendBlogDraft(array $post): array
    {
        if (! self::configured()) {
            return [false, 'The website link is not set up (WEBSITE_URL / WEBSITE_TOKEN).'];
        }
        try {
            $r = Http::withToken(config('ops.website_token'))->acceptJson()->timeout(20)->post(config('ops.website_url') . '/api/ops/blog-draft', $post);
        } catch (\Throwable $e) {
            Log::warning('Blog draft to website failed: ' . $e->getMessage());

            return [false, 'Could not reach the website.'];
        }

        return $r->successful() ? [true, (string) $r->json('edit_url')] : [false, 'The website said: ' . $r->status() . ' ' . mb_substr((string) $r->json('message'), 0, 200)];
    }

    /** Returns [ok, admin link on the website or the reason it failed]. */
    public static function sendFactory(array $factory): array
    {
        if (! self::configured()) {
            return [false, 'The website link is not set up (WEBSITE_URL / WEBSITE_TOKEN).'];
        }
        try {
            $r = Http::withToken(config('ops.website_token'))->acceptJson()->timeout(20)->post(config('ops.website_url') . '/api/ops/factory-draft', $factory);
        } catch (\Throwable $e) {
            Log::warning('Factory to website failed: ' . $e->getMessage());

            return [false, 'Could not reach the website.'];
        }

        return $r->successful() ? [true, (string) $r->json('edit_url')] : [false, 'The website said: ' . $r->status() . ' ' . mb_substr((string) $r->json('message'), 0, 200)];
    }

    /** Returns [ok, ['rules' => ..., 'fields' => ...] or the reason it failed]. */
    public static function seoFields(): array
    {
        if (! self::configured()) {
            return [false, 'The website link is not set up (WEBSITE_URL / WEBSITE_TOKEN).'];
        }
        try {
            $r = Http::withToken(config('ops.website_token'))->acceptJson()->timeout(20)->get(config('ops.website_url') . '/api/ops/seo-fields');
        } catch (\Throwable $e) {
            Log::warning('SEO fields from website failed: ' . $e->getMessage());

            return [false, 'Could not reach the website.'];
        }

        return $r->successful() ? [true, ['rules' => $r->json('rules'), 'fields' => $r->json('fields')]] : [false, 'The website said: ' . $r->status()];
    }

    /** Returns [ok, message]. */
    public static function seoChange(string $key, string $value, string $old, string $reason = ''): array
    {
        if (! self::configured()) {
            return [false, 'The website link is not set up (WEBSITE_URL / WEBSITE_TOKEN).'];
        }
        try {
            $r = Http::withToken(config('ops.website_token'))->acceptJson()->timeout(20)->post(config('ops.website_url') . '/api/ops/seo-fields', ['key' => $key, 'value' => $value, 'old_value' => $old, 'reason' => mb_substr($reason, 0, 300)]);
        } catch (\Throwable $e) {
            Log::warning('SEO change to website failed: ' . $e->getMessage());

            return [false, 'Could not reach the website.'];
        }

        return $r->successful() ? [true, $r->json('changed') ? 'changed' : 'already so'] : [false, 'The website said: ' . $r->status() . ' ' . mb_substr((string) $r->json('message'), 0, 200)];
    }
}
