<?php

namespace App\Services;

use App\Models\TeamItem;

/**
 * SEO team changes go to the website by themselves (Jiten: the SEO team should implement, not only advise).
 * Only search titles and descriptions can change, the website checks the length rules, and a change is refused
 * when the live text is not what the team read (so Jiten's own edits are never overwritten). Every change can be
 * undone with one click in Ops. Code-level ideas are saved as "SEO proposal" for Jiten and Claude.
 */
class SeoSync
{
    public static function waiting()
    {
        return TeamItem::where('team', 'seo')->where('type', 'seo_change')->whereNull('website_state')
            ->whereNotIn('status', ['rejected', 'not_fit'])->orderBy('id');
    }

    public static function run(int $limit = 20): array
    {
        $applied = $failed = 0;
        $error = null;
        foreach (self::waiting()->take($limit)->get() as $item) {
            [$ok, $msg] = WebsiteLink::seoChange($item->d('field_key'), $item->d('new_value'), $item->d('old_value'), $item->d('reason'));
            if ($ok) {
                $applied++;
                $item->forceFill(['website_state' => 'applied'])->saveQuietly();
            } else {
                $failed++;
                $error = $msg;
                if (str_contains($msg, 'reach') || str_contains($msg, 'not set up')) {
                    break;
                }
                $item->forceFill(['website_state' => 'refused', 'data' => array_merge($item->data ?? [], ['notes' => trim($item->d('notes') . "\nWebsite refused: " . $msg)])])->saveQuietly();
            }
        }

        return ['applied' => $applied, 'failed' => $failed, 'error' => $error];
    }

    public static function undo(TeamItem $item): array
    {
        [$ok, $msg] = WebsiteLink::seoChange($item->d('field_key'), $item->d('old_value'), $item->d('new_value'), 'Undo by Jiten');
        if ($ok) {
            $item->forceFill(['website_state' => 'undone', 'status' => 'rejected', 'decided_at' => now()])->saveQuietly();
        }

        return [$ok, $msg];
    }
}
