@extends('layouts.app')
@section('title', '2-step login')
@section('content')
<div class="narrow" style="max-width:460px">
  <div class="page-head"><div><h1>Enter your login code</h1><p class="muted" style="margin:6px 0 0">Open your authenticator app (Google Authenticator, Microsoft Authenticator) and type the 6-digit code shown for this site.</p></div></div>
  <form method="post" action="{{ route('2fa.challenge.verify') }}" class="card form">
    @csrf
    <div><label for="code">6-digit code</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" class="otp-input" required autofocus maxlength="12"></div>
    <button class="btn btn-dark" type="submit">Log in</button>
    <p class="hint" style="margin:0">Lost your phone? Type one of your backup codes (like ABCDE-12345) in the same box. Each backup code works once.</p>
  </form>
</div>
@endsection
