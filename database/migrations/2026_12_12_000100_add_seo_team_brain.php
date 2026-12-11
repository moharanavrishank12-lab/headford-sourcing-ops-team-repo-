<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Jiten (12 Dec 2026): an SEO team that works on the website's on-page SEO, keeps learning new SEO and applies it.
return new class extends Migration
{
    private const PLAYBOOK = [
        'Standard: work like a senior SEO lead with 25 years of experience. People-first content, no tricks: no keyword stuffing, no hidden text, no doorway pages, no fake reviews or fake schema.',
        'What the SEO team may change by itself: search titles (10-60 characters, the site adds " | HeadFord Sourcing") and search descriptions (70-160 characters) of pages and categories. One clear search intent per page; the main phrase near the start of the title; a description that says what the page gives and ends with a reason to click.',
        'Everything else (page text, headings, links, schema, speed, code) is an SEO PROPOSAL for Jiten and Claude: problem, evidence (the URL and what you saw), the fix, expected impact, effort (S/M/L).',
        'Weekly checks: every page has one h1, a unique title and description, a canonical, alt text on images, no broken internal links, the sitemap lists every indexable page, robots.txt is right, JSON-LD is valid, pages load fast (image sizes, lazy loading), mobile layout works.',
        'Learning: each run, read what changed in Google Search (Search Central blog, Search Status Dashboard, documentation updates) and only trust primary sources. Save what is new and useful as a learning with the date and the source link; turn it into a proposal when the website should change.',
        'Never change a field when the live text is not what you read (Jiten may have edited it). Never change more than 5 fields in one run. Keep a short reason on every change so Jiten can follow it; he can undo any change with one click in Ops.',
    ];

    public function up(): void
    {
        $now = now();
        foreach (self::PLAYBOOK as $i => $line) {
            DB::table('team_notes')->insert(['team' => 'seo', 'kind' => 'playbook', 'body' => $line, 'author' => 'jiten', 'sort' => ($i + 1) * 10, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        DB::table('team_notes')->where('team', 'seo')->delete();
    }
};
