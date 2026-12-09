@extends('layouts.app')
@section('title', 'Team work')
@section('content')
<div class="page-head"><div><h1>Team work</h1><p class="muted" style="margin:6px 0 0">Factories, US brands and guides found by the teams. "Waiting for you" comes first.</p></div></div>
<form method="get" class="filter-bar" style="margin-bottom:14px">
  <select name="team" data-autosubmit><option value="">All teams</option>@foreach (\App\Models\TeamItem::TEAMS as $k => $t)@if ($k !== 'tech' && $k !== 'coach')<option value="{{ $k }}" @selected(($f['team'] ?? '') === $k)>{{ $t[0] }}</option>@endif @endforeach</select>
  <select name="status" data-autosubmit><option value="">Any status</option>@foreach (\App\Models\TeamItem::LABELS as $k => $l)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select>
  <input name="q" type="search" value="{{ $f['q'] ?? '' }}" placeholder="Search name">
  <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>Name</th><th>Type</th><th>Where</th><th class="num">Score</th><th>Status</th><th>Updated</th></tr></thead>
  <tbody>
  @forelse ($items as $i)
    <tr>
      <td><a href="{{ route('item', $i) }}"><b>{{ $i->title }}</b></a>@if ($i->jiten_note)<br><span class="small muted">You: {{ \Illuminate\Support\Str::limit($i->jiten_note, 60) }}</span>@endif</td>
      <td class="small">{{ \App\Models\TeamItem::TYPES[$i->type] }}</td>
      <td class="small">{{ $i->d('city') ?: $i->d('website') ?: $i->d('search_phrase') }}</td>
      <td class="num">{{ $i->score ?? '' }}</td>
      <td><span class="badge {{ ['draft_ready' => 'badge-orange', 'approved' => 'badge-ok', 'sent' => 'badge-blue', 'published' => 'badge-ok', 'rejected' => 'badge-bad', 'do_not_contact' => 'badge-bad'][$i->status] ?? 'badge-grey' }}">{{ $i->label() }}</span></td>
      <td class="small">{{ $i->updated_at->setTimezone('Asia/Kolkata')->format('d M') }}</td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">Nothing yet. The teams add work here when they run.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $items->links('partials.pager') }}
@endsection
