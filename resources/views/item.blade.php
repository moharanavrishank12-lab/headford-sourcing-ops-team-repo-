@extends('layouts.app')
@section('title', $item->title)
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('items', ['team' => $item->team]) }}">&larr; {{ \App\Models\TeamItem::TEAMS[$item->team][0] }} work</a><h1>{{ $item->title }}</h1>
  <p class="muted" style="margin:6px 0 0">{{ \App\Models\TeamItem::TYPES[$item->type] }} &middot; <span class="badge badge-grey">{{ $item->label() }}</span>@if ($item->score !== null) &middot; score {{ $item->score }}/10 @endif &middot; added {{ $item->created_at->setTimezone('Asia/Kolkata')->format('d M Y') }}</p></div></div>

<div class="grid grid-2" style="align-items:start">
<div class="card">
  <h3 style="margin-top:0">What the team found</h3>
  <dl class="kv">
    @foreach (['city' => 'City', 'state' => 'State', 'category' => 'Category', 'website' => 'Website', 'source_url' => 'Where found', 'public_email' => 'Public email', 'public_contact' => 'Public contact', 'gstin_check' => 'GSTIN check', 'why_fit' => 'Why it fits', 'invite_code' => 'Invite link code', 'search_phrase' => 'Search phrase', 'meta_description' => 'Google description', 'slug' => 'Web address', 'notes' => 'Notes', 'last_action' => 'Last action'] as $k => $l)
      @if ($item->d($k) !== '')
        <dt>{{ $l }}</dt><dd>@if (in_array($k, ['website', 'source_url']) && preg_match('#^https?://#i', $item->d($k)))<a href="{{ $item->d($k) }}" target="_blank" rel="noopener nofollow">{{ \Illuminate\Support\Str::limit($item->d($k), 70) }}</a>@else{{ $item->d($k) }}@endif</dd>
      @endif
    @endforeach
  </dl>
  @if ($item->d('sources') !== '')<h4>Sources</h4><div class="prose small">{{ \App\Support\Md::html($item->d('sources')) }}</div>@endif
</div>

<form method="post" action="{{ route('decide', $item) }}" class="card form">
  @csrf
  <h3 style="margin-top:0">Your decision</h3>
  @if ($item->type !== 'guide')
    <div><label for="email_subject">Email subject</label><input id="email_subject" name="email_subject" type="text" maxlength="300" value="{{ old('email_subject', $item->d('email_subject')) }}"></div>
    <div><label for="email_body">Email text (edit freely before approving)</label><textarea id="email_body" name="email_body" style="min-height:220px">{{ old('email_body', $item->d('email_body')) }}</textarea></div>
  @else
    <div><label for="body">Guide text</label><textarea id="body" name="body" class="md-input" style="min-height:380px;font-family:ui-monospace,Consolas,monospace;font-size:14px">{{ old('body', $item->d('body')) }}</textarea></div>
  @endif
  <div><label for="jiten_note">Note for the team (why, what to change; they learn from this)</label><input id="jiten_note" name="jiten_note" type="text" maxlength="500" value="{{ old('jiten_note', $item->jiten_note) }}" placeholder="e.g. too long, mention MOQ"></div>
  <div><label for="status">Status</label>
    <select id="status" name="status">
      @foreach (['approved', 'rejected', 'sent', 'replied', 'registered', 'published', 'do_not_contact', 'draft_ready', 'found'] as $s)<option value="{{ $s }}" @selected($item->status === $s)>{{ \App\Models\TeamItem::LABELS[$s] }}</option>@endforeach
    </select></div>
  <div class="btn-row"><button class="btn btn-primary" type="submit">Save decision</button></div>
</form>
</div>
@if ($item->team === 'scout' && $item->type === 'factory')
  @php $want = \App\Services\FactorySync::decision($item); @endphp
  <div class="card" style="margin-top:14px">
    <h3 style="margin-top:0">On the website</h3>
    @if ($item->website_state === 'live')
      <p><b>Live</b> on the website under a public alias (no Verified badge until a factory visit).</p>
    @elseif ($item->website_state === 'pending')
      <p><b>Waiting</b> on the website (hidden): not a clear fit for HFS yet.</p>
    @elseif ($item->website_state === 'reject')
      <p class="muted">Not listed: does not fit HFS now.</p>
    @else
      <p class="muted">Not on the website yet.</p>
    @endif
    @if ($item->d('stage_reason') !== '')<p class="small">Scout's view ({{ $item->d('stage_fit') }}): {{ $item->d('stage_reason') }}</p>@endif
    @if ($item->website_url)<p><a class="btn btn-ghost" href="{{ $item->website_url }}" target="_blank" rel="noopener">Open in website Admin</a></p>@endif
    @if ($item->website_state !== 'live' && $want !== 'reject')
      <form method="post" action="{{ route('towebsite', $item) }}" data-confirm="Put this factory live on the website now?">@csrf<button class="btn btn-dark" type="submit">Put live on website</button></form>
    @endif
  </div>
@endif
@if ($item->type === 'seo_change')
  <div class="card" style="margin-top:14px">
    <h3 style="margin-top:0">On the website</h3>
    <p class="small"><b>Field:</b> {{ $item->d('field_key') }}</p>
    <p class="small"><b>Before:</b> {{ $item->d('old_value') ?: '(empty)' }}</p>
    <p class="small"><b>After:</b> {{ $item->d('new_value') }}</p>
    @if ($item->website_state === 'applied')
      <p><b>Live</b> on the website.</p>
      <form method="post" action="{{ route('seoundo', $item) }}" data-confirm="Put the old text back on the website?">@csrf<button class="btn btn-ghost" type="submit">Undo on website</button></form>
    @elseif ($item->website_state === 'undone')<p class="muted">Undone: the old text is back.</p>
    @elseif ($item->website_state === 'refused')<p class="muted">The website refused this change (see notes).</p>
    @else<p class="muted">Not applied yet.</p>@endif
  </div>
@endif
@if ($item->type === 'guide')
  <form method="post" action="{{ route('toblog', $item) }}" style="margin-top:14px" data-confirm="Copy this guide into Blog as a draft?">@csrf<button class="btn btn-dark" type="submit">Send to website as a blog draft</button></form>
  <div class="card prose" style="margin-top:14px;max-width:820px"><h3>Preview</h3>{{ \App\Support\Md::html($item->d('body')) }}</div>
@endif
@endsection
