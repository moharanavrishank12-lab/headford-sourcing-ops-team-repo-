@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<form method="post" action="{{ route('login') }}" class="card form">
  @csrf
  <h1 style="margin:0 0 6px;font-size:1.5rem">Log in</h1>
  <p class="muted small" style="margin:0 0 10px">Private back office of the HeadFord Sourcing AI teams.</p>
  <div><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
  <div><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
  <button class="btn btn-dark" type="submit">Log in</button>
</form>
@endsection
