<?php

namespace App\Services;

use App\Models\TeamItem;
use Illuminate\Support\Str;

/**
 * Every factory the Factory Scout finds with a score of 6 or more is listed on the website as a hidden,
 * PENDING factory (Admin > Factories). Jiten checks the documents there and approves it; only then is it live.
 * Factories Jiten rejected here, or marked not a fit / do not contact, are never sent.
 */
class FactorySync
{
    public const MIN_SCORE = 6;
    public const SKIP = ['rejected', 'do_not_contact', 'not_fit'];

    public static function waiting()
    {
        return TeamItem::where('team', 'scout')->where('type', 'factory')->whereNull('website_url')
            ->where('score', '>=', self::MIN_SCORE)->whereNotIn('status', self::SKIP);
    }

    /** Returns ['sent' => n, 'failed' => n, 'error' => last reason or null]. */
    public static function run(int $limit = 30): array
    {
        $sent = $failed = 0;
        $error = null;
        foreach (self::waiting()->orderBy('id')->limit($limit)->get() as $item) {
            [$ok, $msg] = self::send($item);
            if ($ok) {
                $sent++;
            } else {
                $failed++;
                $error = $msg;
                if (str_contains($msg, 'reach') || str_contains($msg, 'not set up')) {
                    break; // website down or link missing: try again on the next run
                }
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'error' => $error];
    }

    public static function send(TeamItem $item): array
    {
        $about = trim($item->d('notes'));
        [$ok, $msg] = WebsiteLink::sendFactory([
            'name' => Str::limit($item->title, 160, ''),
            'city' => Str::limit($item->d('city'), 80, ''),
            'state' => Str::limit($item->d('state'), 80, ''),
            'category' => Str::limit($item->d('category'), 160, ''),
            'products' => Str::limit($item->d('category'), 500, ''),
            'gstin' => self::gstinFrom($item->d('gstin_check')),
            'public_email' => Str::limit($item->d('public_email'), 160, ''),
            'source_url' => Str::limit($item->d('source_url'), 500, ''),
            'notes' => Str::limit($about, 2000, ''),
            'score' => $item->score,
            'ops_ref' => $item->id,
        ]);
        if ($ok) {
            $item->forceFill(['website_url' => Str::limit($msg, 300, '')])->saveQuietly();
        }

        return [$ok, $msg];
    }

    private static function gstinFrom(string $text): string
    {
        return preg_match('/\b([0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z])\b/i', $text, $m) ? strtoupper($m[1]) : '';
    }
}
