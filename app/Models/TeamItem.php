<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TeamItem extends Model
{
    protected $fillable = ['team', 'type', 'ukey', 'title', 'status', 'score', 'data', 'jiten_note', 'decided_at', 'website_url', 'website_state'];
    protected $casts = ['data' => 'array', 'decided_at' => 'datetime'];

    public const TEAMS = [
        'scout' => ['Factory Scout', 'Finds Indian factories; the ones that fit HFS go live on the website by themselves'],
        'sales' => ['Sales', 'Finds US brands and drafts first emails'],
        'marketing' => ['Marketing', 'Writes SEO guides for the blog'],
        'tech' => ['Tech', 'Checks GitHub, deploys and Autopilot'],
        'seo' => ['SEO team', 'Checks the website\'s on-page SEO, keeps up with Google changes and fixes search titles and descriptions'],
        'coach' => ['Coach', 'Sunday review of the brain'],
    ];
    public const TYPES = ['factory' => 'Factory', 'buyer' => 'US brand', 'guide' => 'Guide', 'seo_change' => 'SEO change', 'seo_proposal' => 'SEO proposal'];

    // AI may only set these. Jiten's decisions (approved, rejected, sent...) are never overwritten by AI.
    public const AI_STATUSES = ['found', 'draft_ready', 'not_fit', 'no_reply'];
    public const JITEN_STATUSES = ['approved', 'rejected', 'sent', 'replied', 'registered', 'published', 'do_not_contact'];
    public const LABELS = [
        'found' => 'Found', 'draft_ready' => 'Waiting for you', 'not_fit' => 'Not a fit', 'no_reply' => 'No reply',
        'approved' => 'Approved', 'rejected' => 'Rejected', 'sent' => 'Sent', 'replied' => 'Replied',
        'registered' => 'Registered', 'published' => 'Published', 'do_not_contact' => 'Do not contact',
    ];

    public static function keyFor(string $team, string $type, string $title): string
    {
        return Str::limit($team . ':' . $type . ':' . Str::lower(trim(preg_replace('/\s+/', ' ', $title))), 185, '');
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function d(string $k): string
    {
        return (string) ($this->data[$k] ?? '');
    }
}
