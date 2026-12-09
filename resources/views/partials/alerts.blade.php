@if (session('ok') || session('warn') || $errors->any())
  @if (!empty($wrap))<div class="container" style="padding-top:24px">@endif
  @if (session('warn'))
    <div class="alert alert-warn" role="status">{{ session('warn') }}</div>
  @endif
  @if (session('ok'))
    <div class="alert alert-ok" role="status">{{ session('ok') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-bad" role="alert">Please fix the following:
      <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif
  @if (!empty($wrap))</div>@endif
@endif
