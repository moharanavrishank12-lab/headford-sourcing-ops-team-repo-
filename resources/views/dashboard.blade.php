@extends('layouts.app')
@section('title', 'AI teams')
@section('content')
<div class="page-head"><div><h1>AI teams</h1><p class="muted" style="margin:6px 0 0;max-width:820px">What each team did, what is waiting for you, and what they have learned. Everything is stored here in HeadFord Ops (its own app and database). Claude only comes in to do the work; the website stays separate.</p></div></div>

@if ($needs->isNotEmpty() || $waiting->isNotEmpty())
<div class="card" style="border-color:var(--orange);background:var(--orange-soft);margin-bottom:18px">
  <h2 style="margin-top:0">Waiting for you</h2>
  @foreach ($needs as $n)<p style="margin:0 0 6px"><b>{{ \App\Models\TeamItem::TEAMS[$n->team][0] ?? $n->team }}:</b> {{ $n->needs_jiten }} <span class="small muted">({{ $n->created_at->setTimezone('Asia/Kolkata')->format('d M, h:i A') }})</span></p>@endforeach
  @if ($waiting->isNotEmpty())
    <ul style="margin:8px 0 0">@foreach ($waiting as $w)<li><a href="{{ route('item', $w) }}">{{ \App\Models\TeamItem::TYPES[$w->type] }}: {{ $w->title }}</a> <span class="small muted">({{ \App\Models\TeamItem::TEAMS[$w->team][0] }})</span></li>@endforeach</ul>
  @endif
</div>
@endif

<div class="card" style="margin-bottom:18px">
  <h3 style="margin-top:0">Website today @if ($website)<span class="small muted">({{ $website['date'] ?? '' }}, refreshed every 10 minutes)</span>@endif</h3>
  @if (! $linked)
    <p class="small muted" style="margin:0">The website link is not set up yet (WEBSITE_URL and WEBSITE_TOKEN in this app's settings).</p>
  @elseif (! $website)
    <p class="small" style="margin:0"><span class="badge badge-warn">no answer</span> The website did not answer. Check that it is online.</p>
  @else
    <div class="grid grid-4">
      <div><b style="font-size:1.4rem">{{ $website['sales']['new_sourcing_requests'] ?? 0 }}</b><br><span class="small muted">new buyer requests</span></div>
      <div><b style="font-size:1.4rem">{{ $website['operations']['requests_waiting_admin_review'] ?? 0 }}</b><br><span class="small muted">requests waiting review</span></div>
      <div><b style="font-size:1.4rem">{{ $website['factory_scout']['factories_waiting_jiten_approval'] ?? 0 }}</b><br><span class="small muted">factories waiting approval</span></div>
      <div><b style="font-size:1.4rem">{{ $website['factory_scout']['factory_signups_last_7_days'] ?? 0 }}</b><br><span class="small muted">factory sign-ups (7 days)</span></div>
    </div>
  @endif
</div>

<div class="grid grid-3" style="margin-bottom:18px">
  @foreach ($teams as $key => $t)
    <div class="card">
      <div style="display:flex;justify-content:space-between;gap:8px;align-items:baseline"><h3 style="margin:0">{{ $t['name'] }}</h3>
        @if (! $t['last'])<span class="badge badge-grey">not run yet</span>@elseif ($t['last']->created_at->lt(now()->subHours(30)) && $key !== 'coach' && $key !== 'marketing')<span class="badge badge-warn">late</span>@else<span class="badge badge-ok">active</span>@endif</div>
      <p class="small muted" style="margin:4px 0 10px">{{ $t['job'] }}</p>
      <p class="small" style="margin:0">Last run: {{ $t['last'] ? $t['last']->created_at->setTimezone('Asia/Kolkata')->format('d M, h:i A') : '-' }}</p>
      @if ($t['last'])<p class="small" style="margin:4px 0 0">{{ \Illuminate\Support\Str::limit($t['last']->summary, 120) }}</p>@endif
      <p class="small" style="margin:8px 0 0"><b>{{ $t['waiting'] }}</b> waiting for you &middot; <b>{{ $t['week'] }}</b> added this week &middot; <b>{{ $t['learnings'] }}</b> learnings</p>
      @if ($key !== 'tech' && $key !== 'coach')<p style="margin:10px 0 0"><a class="btn btn-ghost btn-sm" href="{{ route('items', ['team' => $key]) }}">See work</a></p>@endif
    </div>
  @endforeach
</div>

<div class="card" style="margin-bottom:18px">
  <h3 style="margin-top:0">Work added per day (last 14 days)</h3>
  <div class="bars" role="img" aria-label="Items added per day">
    @foreach ($chart as $c)
      <div class="bar-col" title="{{ $c['day'] }}: {{ $c['n'] }}"><span class="bar-n">{{ $c['n'] ?: '' }}</span><span class="bar" style="height:{{ max(2, round($c['n'] / $max * 120)) }}px"></span><span class="bar-d">{{ $c['day'] }}</span></div>
    @endforeach
  </div>
</div>

<div class="grid grid-2">
  <div class="card"><h3 style="margin-top:0">Latest runs</h3>
    @forelse ($runs as $r)<p class="small" style="margin:0 0 8px"><b>{{ \App\Models\TeamItem::TEAMS[$r->team][0] ?? $r->team }}</b> &middot; {{ $r->created_at->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}<br>{{ $r->summary }}</p>@empty<p class="muted small">No runs yet.</p>@endforelse
  </div>
  <div class="card"><h3 style="margin-top:0">Suggestions from the teams</h3>
    @forelse ($suggestions as $s)<p class="small" style="margin:0 0 8px"><b>{{ \App\Models\TeamItem::TEAMS[$s->team][0] ?? $s->team }}:</b> {{ $s->body }}</p>@empty<p class="muted small">None yet.</p>@endforelse
  </div>
</div>
@endsection
