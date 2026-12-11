<?php

namespace App\Http\Controllers;

use App\Models\TeamItem;
use App\Models\TeamNote;
use App\Models\TeamRun;
use App\Services\FactorySync;
use App\Services\SeoSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The AI teams' door into HeadFord Ops (its own app and database). Claude reads the brain and Jiten's
 * decisions here and writes its work here; nothing is kept inside Claude.
 * Locked by OPS_TEAM_TOKEN (Authorization: Bearer ...). Wrong or missing token = 404.
 * AI can add and update work, add learnings and suggestions, and log runs. It can never
 * approve, send, publish, delete Jiten's lines or change Jiten's decisions.
 */
class TeamApiController extends Controller
{
    private const DATA_KEYS = ['city', 'state', 'category', 'source_url', 'public_email', 'public_contact', 'website', 'gstin_check', 'stage_fit', 'stage_reason', 'invite_code',
        'why_fit', 'email_subject', 'email_body', 'search_phrase', 'meta_description', 'slug', 'body', 'sources', 'notes', 'last_action',
        'field_key', 'old_value', 'new_value', 'reason', 'page_url', 'problem', 'fix', 'impact', 'effort', 'evidence'];

    private function auth(Request $request): void
    {
        $token = (string) config('ops.team_token');
        abort_if(strlen($token) < 32 || ! hash_equals($token, (string) $request->bearerToken()), 404);
    }

    private function teamRule(): array
    {
        return ['required', Rule::in(array_keys(TeamItem::TEAMS))];
    }

    public function brain(Request $request)
    {
        $this->auth($request);
        $team = $request->validate(['team' => $this->teamRule()])['team'];
        $notes = TeamNote::whereIn('team', ['all', $team])->orderBy('sort')->orderBy('id')->get(['id', 'team', 'kind', 'body', 'author', 'created_at']);

        return response()->json([
            'jiten_rules' => $notes->where('kind', 'rule')->values(),
            'playbook' => $notes->where('kind', 'playbook')->where('team', $team)->values(),
            'learnings' => $notes->where('kind', 'learning')->where('team', $team)->values(),
            'suggestions' => $notes->where('kind', 'suggestion')->where('team', $team)->values(),
            'order' => 'jiten_rules win, then playbook, then learnings',
        ]);
    }

    public function items(Request $request)
    {
        $this->auth($request);
        $q = $request->validate(['team' => $this->teamRule(), 'type' => ['nullable', Rule::in(array_keys(TeamItem::TYPES))],
            'status' => 'nullable|string|max:30', 'updated_since' => 'nullable|date', 'limit' => 'nullable|integer|min:1|max:1000']);
        $items = TeamItem::where('team', $q['team'])
            ->when($q['type'] ?? null, fn ($x, $t) => $x->where('type', $t))
            ->when($q['status'] ?? null, fn ($x, $s) => $x->where('status', $s))
            ->when($q['updated_since'] ?? null, fn ($x, $d) => $x->where('updated_at', '>=', $d))
            ->latest('updated_at')->limit($q['limit'] ?? 500)->get(['id', 'type', 'title', 'status', 'score', 'data', 'jiten_note', 'decided_at', 'updated_at']);

        return response()->json(['items' => $items]);
    }

    public function saveItems(Request $request)
    {
        $this->auth($request);
        $in = $request->validate([
            'team' => $this->teamRule(),
            'items' => 'required|array|min:1|max:30',
            'items.*.type' => ['required', Rule::in(array_keys(TeamItem::TYPES))],
            'items.*.title' => 'required|string|max:180',
            'items.*.status' => ['nullable', Rule::in(TeamItem::AI_STATUSES)],
            'items.*.score' => 'nullable|integer|min:0|max:10',
            'items.*.data' => 'nullable|array',
            'items.*.data.*' => 'nullable|string|max:20000',
        ]);
        $created = $updated = $kept = 0;
        DB::transaction(function () use ($in, &$created, &$updated, &$kept) {
            foreach ($in['items'] as $it) {
                $data = array_intersect_key($it['data'] ?? [], array_flip(self::DATA_KEYS));
                foreach (['source_url', 'website'] as $u) {
                    if (isset($data[$u]) && ! preg_match('#^https?://#i', $data[$u])) {
                        unset($data[$u]); // links must be real web links
                    }
                }
                $key = TeamItem::keyFor($in['team'], $it['type'], $it['title']);
                $item = TeamItem::where('ukey', $key)->first();
                if (! $item) {
                    TeamItem::create(['team' => $in['team'], 'type' => $it['type'], 'ukey' => $key, 'title' => trim($it['title']),
                        'status' => $it['status'] ?? 'found', 'score' => $it['score'] ?? null, 'data' => $data]);
                    $created++;
                    continue;
                }
                if (in_array($item->status, TeamItem::JITEN_STATUSES, true)) {
                    $kept++; // Jiten already decided: AI cannot change it
                    continue;
                }
                $item->update(['status' => $it['status'] ?? $item->status, 'score' => $it['score'] ?? $item->score, 'data' => array_merge($item->data ?? [], $data)]);
                $updated++;
            }
        });

        // Factory Scout finds (score 6+) go to the website as hidden, pending listings for Jiten to approve.
        $website = match ($in['team']) { 'scout' => FactorySync::run(), 'seo' => SeoSync::run(), default => null };

        return response()->json(['ok' => true, 'created' => $created, 'updated' => $updated, 'unchanged_jiten_decided' => $kept] + ($website ? ['website' => $website] : []));
    }

    /** Sends any Factory Scout finds that are not on the website yet (score 6+, not rejected). */
    public function syncFactories(Request $request)
    {
        $this->auth($request);

        return response()->json(['ok' => true, 'website' => FactorySync::run(), 'still_waiting' => FactorySync::waiting()->count()]);
    }

    public function addNotes(Request $request, string $kind)
    {
        $this->auth($request);
        abort_unless(in_array($kind, ['learnings', 'suggestions'], true), 404);
        $max = $kind === 'learnings' ? 3 : 5;
        $in = $request->validate(['team' => $this->teamRule(), 'lines' => "required|array|min:1|max:{$max}", 'lines.*' => 'required|string|max:400']);
        foreach ($in['lines'] as $l) {
            TeamNote::create(['team' => $in['team'], 'kind' => rtrim($kind, 's'), 'body' => trim(strip_tags($l)), 'author' => 'ai']);
        }

        return response()->json(['ok' => true, 'added' => count($in['lines'])]);
    }

    // Coach: tidy AI learnings. Only lines written by AI can be removed or promoted.
    public function review(Request $request)
    {
        $this->auth($request);
        $in = $request->validate(['team' => $this->teamRule(), 'remove_ids' => 'nullable|array|max:50', 'remove_ids.*' => 'integer',
            'promote_ids' => 'nullable|array|max:10', 'promote_ids.*' => 'integer']);
        $base = fn () => TeamNote::where('team', $in['team'])->where('author', 'ai')->where('kind', 'learning');
        $removed = $base()->whereIn('id', $in['remove_ids'] ?? [])->delete();
        $promoted = $base()->whereIn('id', $in['promote_ids'] ?? [])->update(['kind' => 'playbook', 'sort' => 500]);

        return response()->json(['ok' => true, 'removed' => $removed, 'promoted' => $promoted]);
    }

    public function logRun(Request $request)
    {
        $this->auth($request);
        $in = $request->validate(['team' => $this->teamRule(), 'summary' => 'required|string|max:500', 'needs_jiten' => 'nullable|string|max:500',
            'numbers' => 'nullable|array|max:20', 'numbers.*' => 'nullable|numeric']);
        TeamRun::create(['team' => $in['team'], 'summary' => strip_tags($in['summary']), 'needs_jiten' => isset($in['needs_jiten']) ? strip_tags($in['needs_jiten']) : null, 'numbers' => $in['numbers'] ?? null]);

        return response()->json(['ok' => true]);
    }

    /** The daily log, newest first (for the daily report to Jiten). */
    public function runs(Request $request)
    {
        $this->auth($request);
        $in = $request->validate(['since' => 'nullable|date', 'limit' => 'nullable|integer|min:1|max:200']);
        $runs = TeamRun::when($in['since'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d))
            ->latest()->take($in['limit'] ?? 50)->get(['team', 'summary', 'needs_jiten', 'numbers', 'created_at']);

        return response()->json(['ok' => true, 'runs' => $runs]);
    }

    /** SEO team: the search titles/descriptions it may change, with their live values (read from the website). */
    public function seoFields(Request $request)
    {
        $this->auth($request);
        [$ok, $data] = \App\Services\WebsiteLink::seoFields();

        return $ok ? response()->json(['ok' => true] + $data) : response()->json(['ok' => false, 'message' => $data], 502);
    }
}
