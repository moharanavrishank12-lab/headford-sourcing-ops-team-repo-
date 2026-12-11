<?php

namespace App\Services;

use App\Models\TeamItem;
use Illuminate\Support\Str;

/**
 * Factory Scout finds go to the website by themselves (Jiten's rule: a factory that meets HFS's criteria
 * goes live without waiting for anyone). What each one gets:
 *  - live:    Jiten approved it here, OR the Scout judged it a "go" for HFS's current stage, it scored 6+
 *             and shows a valid GSTIN. Live = listed under a public alias, WITHOUT the Verified badge
 *             (that still needs a factory visit).
 *  - reject:  Jiten rejected it / marked not a fit / do not contact / "too big", or the Scout judged it "no".
 *  - pending: score 6+ but not a clear go yet (waits on the website, hidden).
 * The website only ever changes factories the Scout listed that are still pending, so nothing Jiten or a
 * factory decided on the website is overwritten.
 */
class FactorySync
{
    public const MIN_SCORE = 6;
    public const SKIP = ['rejected', 'do_not_contact', 'not_fit'];

    public static function decision(TeamItem $item): ?string
    {
        if (in_array($item->status, self::SKIP, true) || str_contains(mb_strtolower((string) $item->jiten_note), 'too big')) {
            return 'reject';
        }
        if ($item->status === 'approved') {
            return 'live';
        }
        $fit = mb_strtolower(trim($item->d('stage_fit')));
        if ($fit === 'no') {
            return 'reject';
        }
        if (($item->score ?? 0) < self::MIN_SCORE) {
            return null;
        }

        return $fit === 'go' && self::gstinFrom($item->d('gstin_check')) !== '' ? 'live' : 'pending';
    }

    /** Finds whose website state is not what it should be (never sent, or the decision changed). */
    public static function waiting()
    {
        return TeamItem::where('team', 'scout')->where('type', 'factory')->orderBy('id')->get()
            ->filter(function (TeamItem $i) {
                $want = self::decision($i);

                return $want !== null && $want !== $i->website_state;
            })->values();
    }

    /** Returns ['sent' => n, 'live' => n, 'failed' => n, 'error' => last reason or null]. */
    public static function run(int $limit = 60): array
    {
        $sent = $live = $failed = 0;
        $error = null;
        foreach (self::waiting()->take($limit) as $item) {
            [$ok, $msg] = self::send($item);
            if ($ok) {
                $sent++;
                $live += $item->website_state === 'live' ? 1 : 0;
            } else {
                $failed++;
                $error = $msg;
                if (str_contains($msg, 'reach') || str_contains($msg, 'not set up')) {
                    break; // website down or link missing: try again on the next run
                }
            }
        }

        return ['sent' => $sent, 'live' => $live, 'failed' => $failed, 'error' => $error];
    }

    public static function send(TeamItem $item, ?string $decision = null): array
    {
        $decision ??= self::decision($item) ?? 'pending';
        $notes = trim(implode("\n", array_filter([
            $item->d('stage_reason') !== '' ? 'Why (HFS stage fit: ' . $item->d('stage_fit') . '): ' . $item->d('stage_reason') : null,
            $item->d('notes'),
            $item->jiten_note ? 'Jiten in Ops: ' . $item->jiten_note : null,
        ])));
        [$ok, $msg] = WebsiteLink::sendFactory([
            'name' => Str::limit($item->title, 160, ''),
            'city' => Str::limit($item->d('city'), 80, ''),
            'state' => Str::limit($item->d('state'), 80, ''),
            'category' => Str::limit($item->d('category'), 160, ''),
            'products' => Str::limit($item->d('category'), 500, ''),
            'gstin' => self::gstinFrom($item->d('gstin_check')),
            'public_email' => Str::limit($item->d('public_email'), 160, ''),
            'source_url' => Str::limit($item->d('source_url'), 500, ''),
            'notes' => Str::limit($notes, 2000, ''),
            'score' => $item->score,
            'ops_ref' => $item->id,
            'decision' => $decision,
        ]);
        if ($ok) {
            $item->forceFill(['website_url' => $msg !== '' ? Str::limit($msg, 300, '') : $item->website_url, 'website_state' => $decision])->saveQuietly();
        }

        return [$ok, $msg];
    }

    public static function gstinFrom(string $text): string
    {
        return preg_match('/\b([0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z])\b/i', $text, $m) ? strtoupper($m[1]) : '';
    }
}
