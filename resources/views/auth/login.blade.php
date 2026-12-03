@extends('layouts.app')
@section('title', 'Sign in — Rhema Bible College')
@section('content')
<section class="auth-page"><div class="auth-story"><p class="eyebrow eyebrow-light">Welcome back</p><h1>Continue your<br><em>journey in the Word.</em></h1><p>Sign in to continue learning or open your staff workspace.</p><div class="auth-verse">“Be diligent to present yourself approved to God...”<small>2 Timothy 2:15</small></div></div><div class="auth-panel"><p class="eyebrow">Rhema Bible College Online</p><h2>Sign in to your account</h2><p class="auth-subtitle">Students, staff and administrators use their assigned email and password here.</p>
    @if($errors->any())<div class="form-alert" role="alert">{{ $errors->first() }}</div>@endif
    <form class="form-stack" method="POST" action="{{ route('login.store') }}">@csrf
        <label class="field"><span>Email address</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>@error('email')<small>{{ $message }}</small>@enderror</label>
        <label class="field"><span>Password</span><input name="password" type="password" autocomplete="current-password" required></label>
        <label class="check-field"><input type="checkbox" name="remember" value="1"><span>Keep me signed in on this device</span></label>
        <button class="button button-full" type="submit">Sign in <span aria-hidden="true">→</span></button>
    </form><p class="auth-switch">New student? <a href="{{ route('register') }}">Create an account</a></p></div></section>
@endsection
