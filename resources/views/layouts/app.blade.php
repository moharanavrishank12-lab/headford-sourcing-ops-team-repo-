<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', 'Teams') · HeadFord Ops</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
  <link rel="icon" href="{{ asset('favicon.ico') }}">
</head>
<body>
@auth
<div class="admin-top"><a class="brand" href="{{ route('dashboard') }}">HeadFord Ops</a><button data-toggle="admin-side" aria-controls="admin-side" aria-expanded="false">Menu</button></div>
<div class="admin-shell">
  <aside class="admin-side" id="admin-side">
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark"><span></span></span>HeadFord Ops</a>
    <nav>
      @foreach ([['dashboard', 'Dashboard'], ['items', 'Work'], ['brain', 'Brain'], ['runs', 'Daily log']] as [$r, $label])
        <a href="{{ route($r) }}" class="{{ request()->routeIs($r) || ($r === 'items' && request()->routeIs('item')) ? 'active' : '' }}">{{ $label }}</a>
      @endforeach
      <div class="side-label">Account</div>
      <a href="{{ route('2fa.setup') }}" class="{{ request()->routeIs('2fa.setup') ? 'active' : '' }}">2-step login</a>
      <a href="{{ route('password.edit') }}" class="{{ request()->routeIs('password.*') ? 'active' : '' }}">Change password</a>
      @if (config('ops.website_url'))<a href="{{ config('ops.website_url') }}/admin" target="_blank" rel="noopener">Website admin</a>@endif
      <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" style="all:unset;display:block;cursor:pointer;color:#fff;padding:9px 12px;font-weight:600">Log out</button></form>
    </nav>
  </aside>
  <main class="admin-main">
    <div style="padding-top:20px">@include('partials.alerts')</div>
    @yield('content')
  </main>
</div>
@else
<main class="container" style="max-width:460px;padding:60px 16px">
  <p style="text-align:center;margin-bottom:24px"><span class="brand" style="justify-content:center"><span class="brand-mark"><span></span></span>HeadFord Ops</span></p>
  @include('partials.alerts')
  @yield('content')
</main>
@endauth
@stack('scripts')
<script src="{{ asset('js/ops.js') }}?v=1"></script>
</body>
</html>
