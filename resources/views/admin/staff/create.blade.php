@extends('layouts.portal')
@section('title', 'Create staff login — Rhema Bible College')
@section('workspace-title', 'Create staff login')
@section('content')
<section class="portal-page portal-page-narrow">
    <header class="portal-heading"><div><p class="eyebrow"><a href="{{ route('admin.dashboard') }}">Administration</a> / <a href="{{ route('admin.staff.index') }}">Staff logins</a></p><h1>Create staff login</h1><p>Set the account details, then share the temporary password directly with the staff member.</p></div></header>
    <form class="portal-form portal-panel" method="POST" action="{{ route('admin.staff.store') }}">@csrf
        <label class="field"><span>Staff member name</span><input name="name" value="{{ old('name') }}" autocomplete="name" required>@error('name')<small>{{ $message }}</small>@enderror</label>
        <label class="field"><span>Email address</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<small>{{ $message }}</small>@enderror</label>
        <div class="portal-form-grid"><label class="field"><span>Initial password</span><input name="password" type="password" autocomplete="new-password" required><small>12+ characters, upper and lowercase letters, and a number.</small>@error('password')<small>{{ $message }}</small>@enderror</label><label class="field"><span>Confirm password</span><input name="password_confirmation" type="password" autocomplete="new-password" required></label></div>
        <div class="portal-form-actions"><a class="text-link-green" href="{{ route('admin.staff.index') }}">Cancel</a><button class="button" type="submit">Create staff login <span aria-hidden="true">→</span></button></div>
    </form>
</section>
@endsection
