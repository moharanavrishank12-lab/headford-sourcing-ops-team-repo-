<?php

namespace App\Http\Controllers;

use App\Services\FactorySync;
use App\Services\SeoSync;
use App\Services\WebsiteLink;
use App\Models\TeamItem;
use App\Models\TeamNote;
use App\Models\TeamRun;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $teams = collect(TeamItem::TEAMS)->map(function ($t, $key) {
            $last = TeamRun::where('team', $key)->latest('id')->first();

            return [
                'name' => $t[0], 'job' => $t[1], 'last' => $last,
                'waiting' => TeamItem::where('team', $key)->where('status', 'draft_ready')->count(),
                'week' => TeamItem::where('team', $key)->where('created_at', '>=', now()->subDays(7))->count(),
                'learnings' => TeamNote::where('team', $key)->where('kind', 'learning')->count(),
            ];
        });
        // Work added per day for the last 14 days (all teams), for the bar chart.
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->startOfDay());
        $counts = TeamItem::where('created_at', '>=', $days->first())->get(['created_at'])->groupBy(fn ($i) => $i->created_at->toDateString())->map->count();
        $chart = $days->map(fn ($d) => ['day' => $d->format('d M'), 'n' => $counts[$d->toDateString()] ?? 0]);

        return view('dashboard', [
            'website' => WebsiteLink::numbers(), 'linked' => WebsiteLink::configured(),
            'teams' => $teams, 'chart' => $chart, 'max' => max(1, $chart->max('n')),
            'waiting' => TeamItem::where('status', 'draft_ready')->latest('updated_at')->take(15)->get(),
            'needs' => TeamRun::whereNotNull('needs_jiten')->where('needs_jiten', '!=', '-')->where('created_at', '>=', now()->subDays(3))->latest('id')->take(10)->get(),
            'runs' => TeamRun::latest('id')->take(12)->get(),
            'suggestions' => TeamNote::where('kind', 'suggestion')->latest('id')->take(8)->get(),
        ]);
    }

    public function items(Request $request)
    {
        $f = $request->validate(['team' => ['nullable', Rule::in(array_keys(TeamItem::TEAMS))], 'type' => ['nullable', Rule::in(array_keys(TeamItem::TYPES))],
            'status' => ['nullable', Rule::in(array_keys(TeamItem::LABELS))], 'q' => 'nullable|string|max:100']);
        $items = TeamItem::query()
            ->when($f['team'] ?? null, fn ($x, $v) => $x->where('team', $v))
            ->when($f['type'] ?? null, fn ($x, $v) => $x->where('type', $v))
            ->when($f['status'] ?? null, fn ($x, $v) => $x->where('status', $v))
            ->when($f['q'] ?? null, fn ($x, $v) => $x->where('title', 'like', '%' . $v . '%'))
            ->orderByRaw("case when status = 'draft_ready' then 0 else 1 end")->latest('updated_at')->paginate(40)->withQueryString();

        return view('items', ['items' => $items, 'f' => $f]);
    }

    public function show(TeamItem $item)
    {
        return view('item', ['item' => $item]);
    }

    public function decide(Request $request, TeamItem $item)
    {
        $in = $request->validate([
            'status' => ['required', Rule::in(array_merge(TeamItem::JITEN_STATUSES, ['draft_ready', 'found']))],
            'jiten_note' => 'nullable|string|max:500',
            'email_subject' => 'nullable|string|max:300',
            'email_body' => 'nullable|string|max:20000',
            'body' => 'nullable|string|max:100000',
        ]);
        $data = $item->data ?? [];
        foreach (['email_subject', 'email_body', 'body'] as $k) {
            if ($request->has($k)) {
                $data[$k] = (string) $in[$k];
            }
        }
        $item->update(['status' => $in['status'], 'jiten_note' => $in['jiten_note'] ?? $item->jiten_note, 'data' => $data, 'decided_at' => now()]);

        return back()->with('ok', 'Saved: ' . $item->label() . '. The team will see your decision on its next run.');
    }

    public function toBlog(TeamItem $item)
    {
        abort_unless($item->type === 'guide', 404);
        [$ok, $msg] = WebsiteLink::sendBlogDraft([
            'title' => Str::limit($item->title, 160, ''), 'slug' => Str::slug($item->d('slug') ?: $item->title),
            'meta_description' => Str::limit($item->d('meta_description'), 170, ''), 'body' => $item->d('body'),
        ]);
        if (! $ok) {
            return back()->withErrors(['website' => $msg]);
        }
        $item->update(['status' => 'approved', 'decided_at' => now(), 'jiten_note' => 'Sent to the website as a blog draft']);

        return back()->with('ok', 'Sent to the website as a blog DRAFT. Open it there, read it, then publish: ' . $msg);
    }

    public function toWebsite(TeamItem $item)
    {
        abort_unless($item->team === 'scout' && $item->type === 'factory', 404);
        [$ok, $msg] = FactorySync::send($item, 'live');

        return $ok ? back()->with('ok', 'Factory is live on the website (public alias, no Verified badge until a visit).')
            : back()->withErrors(['website' => $msg]);
    }

    public function seoUndo(TeamItem $item)
    {
        abort_unless($item->team === 'seo' && $item->type === 'seo_change' && $item->website_state === 'applied', 404);
        [$ok, $msg] = SeoSync::undo($item);

        return $ok ? back()->with('ok', 'Undone: the website shows the old text again.') : back()->withErrors(['website' => $msg]);
    }

    public function brain()
    {
        $notes = TeamNote::orderBy('sort')->orderBy('id')->get()->groupBy('team');

        return view('brain', ['notes' => $notes]);
    }

    public function saveNote(Request $request, ?TeamNote $note = null)
    {
        $in = $request->validate(['team' => ['required', Rule::in(array_merge(['all'], array_keys(TeamItem::TEAMS)))],
            'kind' => ['required', Rule::in(['rule', 'playbook', 'learning', 'suggestion'])], 'body' => 'required|string|max:1000']);
        if ($note?->exists) {
            $note->update(['body' => $in['body'], 'author' => 'jiten']);
        } else {
            TeamNote::create($in + ['author' => 'jiten', 'sort' => 5]);
        }

        return back()->with('ok', 'Brain updated. Teams use it from their next run.');
    }

    public function deleteNote(TeamNote $note)
    {
        $note->delete();

        return back()->with('ok', 'Line removed.');
    }

    public function runs()
    {
        return view('runs', ['runs' => TeamRun::latest('id')->paginate(50)]);
    }
}
