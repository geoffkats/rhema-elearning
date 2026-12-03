@extends('layouts.app')
@section('title', 'Create a student account — Rhema Bible College')
@section('content')
<section class="auth-page"><div class="auth-story"><p class="eyebrow eyebrow-light">Start here</p><h1>Take the next step<br><em>in your calling.</em></h1><p>Create your online student account to access courses, lessons and study materials from Rhema Bible College.</p><div class="auth-verse">“Study to show yourself approved...”<small>2 Timothy 2:15</small></div></div><div class="auth-panel"><p class="eyebrow">Online campus</p><h2>Create your account</h2><p class="auth-subtitle">Use your own email address so your learning stays with you.</p>
    @if($errors->any())<div class="form-alert" role="alert">Please review the highlighted fields below.</div>@endif
    <form class="form-stack" method="POST" action="{{ route('register.store') }}">@csrf
        <label class="field"><span>Full name</span><input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120">@error('name')<small>{{ $message }}</small>@enderror</label>
        <label class="field"><span>Email address</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<small>{{ $message }}</small>@enderror</label>
        <label class="field"><span>Create a password</span><input name="password" type="password" autocomplete="new-password" required><small>At least 10 characters, including upper and lower case letters and a number.</small>@error('password')<small>{{ $message }}</small>@enderror</label>
        <label class="field"><span>Confirm password</span><input name="password_confirmation" type="password" autocomplete="new-password" required></label>
        <button class="button button-full" type="submit">Create student account <span aria-hidden="true">→</span></button>
    </form><p class="auth-switch">Already registered? <a href="{{ route('login') }}">Sign in</a></p></div></section>
@endsection
