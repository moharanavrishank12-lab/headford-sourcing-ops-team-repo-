@extends('layouts.app')
@section('title', '2-step login')
@section('content')
<div class="page-head"><h1>2-step login</h1></div>
@if ($enabled)
  <div class="card form" style="max-width:640px">
    <p style="margin:0"><span class="badge badge-ok">On</span> Every admin login asks for a code from your phone, so a stolen password alone cannot open the admin panel.</p>
    @if ($codes)
      <div class="note"><b>Save these backup codes now</b> (print or write them down and keep them safe). Each one works once if you lose your phone. They will not be shown again.</div>
      <div class="codes">@foreach ($codes as $c)<span>{{ $c }}</span>@endforeach</div>
    @endif
  </div>
@else
  <div class="card" style="max-width:760px;display:grid;gap:16px">
    @if (! auth()->user()->must_change_password)<p class="note" style="margin:0"><b>Step 2 of 2:</b> connect your phone. You only do this once.</p>@endif
    <ol style="margin:0;padding-left:20px;display:grid;gap:6px">
      <li>Install <b>Google Authenticator</b> or <b>Microsoft Authenticator</b> on your phone (free).</li>
      <li>In the app tap <b>+</b> and scan this QR code. If you can't scan, choose "Enter a setup key" and type the key below.</li>
      <li>Type the 6-digit code the app shows and press Turn on.</li>
    </ol>
    <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:start">
      <div class="qr" id="qr" data-uri="{{ $uri }}" role="img" aria-label="QR code for your authenticator app"></div>
      <div style="display:grid;gap:8px;min-width:0;flex:1">
        <label>Setup key</label>
        <div class="secret">{{ trim(chunk_split($secret, 4, ' ')) }}</div>
        <form method="post" action="{{ route('2fa.confirm') }}" class="form" style="margin-top:8px">
          @csrf
          <div><label for="code">6-digit code from the app</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" class="otp-input" required maxlength="7"></div>
          <button class="btn btn-primary" type="submit">Turn on 2-step login</button>
        </form>
      </div>
    </div>
  </div>
  @push('scripts')<script src="{{ asset('js/qrcode-generator.js') }}"></script>@endpush
@endif
@endsection
