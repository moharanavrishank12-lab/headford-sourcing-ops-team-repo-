@extends('layouts.app')
@section('title', 'Change password')
@section('content')
<div class="page-head"><div><h1>Change password</h1>@if (auth()->user()->must_change_password)<p class="note" style="margin:6px 0 0"><b>Step 1 of 2:</b> choose your own password (at least 10 characters with letters and numbers).</p>@endif</div></div>
<form method="post" action="{{ route('password.update') }}" class="card form" style="max-width:520px">
  @csrf
  <div><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
  <div><label for="password">New password</label><input id="password" name="password" type="password" required autocomplete="new-password"></div>
  <div><label for="password_confirmation">New password again</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
  <button class="btn btn-primary" type="submit">Save password</button>
</form>
@endsection
