@extends('layouts.app')
@section('title', 'Team brain')
@section('content')
<div class="page-head"><div><h1>Team brain</h1><p class="muted" style="margin:6px 0 0;max-width:820px">What the teams know. Each team reads this before every run. Order: your rules win, then the playbook, then what they learned. Lines you write or edit are marked "you"; the teams can never delete them.</p></div></div>
@php $sections = ['all' => ['Rules for all teams (yours)', ['rule']]] + collect(\App\Models\TeamItem::TEAMS)->except('coach')->map(fn ($t) => [$t[0], ['playbook', 'learning', 'suggestion']])->all(); @endphp
@foreach ($sections as $team => [$title, $kinds])
  <h2 style="margin-top:24px">{{ $title }}</h2>
  @foreach ($kinds as $kind)
    @php $lines = ($notes[$team] ?? collect())->where('kind', $kind); @endphp
    @if ($team !== 'all')<h4 style="margin:12px 0 6px">{{ ['playbook' => 'Playbook', 'learning' => 'Learned by the team', 'suggestion' => 'Suggestions for you'][$kind] }}</h4>@endif
    <div style="max-width:920px;display:grid;gap:8px">
      @forelse ($lines as $n)
        <form method="post" action="{{ route('note.update', $n) }}" class="card brain-row">
          @csrf <input type="hidden" name="team" value="{{ $team }}"><input type="hidden" name="kind" value="{{ $kind }}">
          <span class="badge {{ $n->author === 'jiten' ? 'badge-orange' : 'badge-blue' }}">{{ $n->author === 'jiten' ? 'you' : 'AI' }}</span>
          <textarea name="body" maxlength="1000" rows="2">{{ $n->body }}</textarea>
          <div class="btn-row"><button class="btn btn-ghost btn-sm" type="submit">Save</button><button class="btn btn-danger btn-sm" type="submit" form="del-note-{{ $n->id }}">Remove</button></div>
        </form>
        <form method="post" action="{{ route('note.delete', $n) }}" id="del-note-{{ $n->id }}" data-confirm="Remove this line?">@csrf @method('DELETE')</form>
      @empty
        <p class="small muted" style="margin:0">Nothing yet.</p>
      @endforelse
      @if ($kind !== 'suggestion')
      <form method="post" action="{{ route('note.store') }}" class="card brain-row" style="border-style:dashed">
        @csrf <input type="hidden" name="team" value="{{ $team }}"><input type="hidden" name="kind" value="{{ $kind }}">
        <span class="badge badge-grey">new</span><textarea name="body" maxlength="1000" rows="2" required placeholder="Add a line"></textarea><div><button class="btn btn-primary btn-sm" type="submit">Add</button></div>
      </form>
      @endif
    </div>
  @endforeach
@endforeach
@endsection
