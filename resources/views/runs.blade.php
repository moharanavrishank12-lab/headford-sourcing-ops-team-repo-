@extends('layouts.app')
@section('title', 'Team daily log')
@section('content')
<div class="page-head"><div><h1>Team daily log</h1><p class="muted" style="margin:6px 0 0">One line per team run, newest first.</p></div></div>
<div class="table-wrap"><table>
  <thead><tr><th>When (IST)</th><th>Team</th><th>Done</th><th>Needs you</th></tr></thead>
  <tbody>
  @forelse ($runs as $r)
    <tr><td class="small">{{ $r->created_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td><td>{{ \App\Models\TeamItem::TEAMS[$r->team][0] ?? $r->team }}</td><td class="small">{{ $r->summary }}</td><td class="small">{{ $r->needs_jiten ?: '-' }}</td></tr>
  @empty
    <tr><td colspan="4" class="muted">No runs yet.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $runs->links('partials.pager') }}
@endsection
