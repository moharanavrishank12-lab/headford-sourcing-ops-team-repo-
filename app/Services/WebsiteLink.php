<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The only connection between HeadFord Ops and the website: HTTPS + the website's secret token.
 * Ops can read the website's daily numbers and send a guide as a BLOG DRAFT. Nothing else.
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

        return Cache::remember('website.numbers', 600, function () {
            try {
                $r = Http::withToken(config('ops.website_token'))->acceptJson()->timeout(15)->get(config('ops.website_url') . '/team-report');

                return $r->successful() ? $r->json() : null;
            } catch (\Throwable $e) {
                report($e);

                return null;
            }
        });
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
            report($e);

            return [false, 'Could not reach the website.'];
        }

        return $r->successful() ? [true, (string) $r->json('edit_url')] : [false, 'The website said: ' . $r->status() . ' ' . mb_substr((string) $r->json('message'), 0, 200)];
    }
}
