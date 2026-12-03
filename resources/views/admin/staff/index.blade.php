@extends('layouts.portal')
@section('title', 'Staff accounts — Rhema Bible College')
@section('workspace-title', 'Staff accounts')
@section('content')
<section class="portal-page">
    <header class="portal-heading"><div><p class="eyebrow"><a href="{{ route('admin.dashboard') }}">Administration</a> / Access</p><h1>Staff logins</h1><p>Manage staff access to the college learning workspace.</p></div><a class="button" href="{{ route('admin.staff.create') }}">＋ Create staff login</a></header>
    @if(session('status'))<div class="portal-notice" role="status">{{ session('status') }}</div>@endif
    <section class="portal-panel"><div class="portal-panel-heading"><div><p class="eyebrow">Access directory</p><h2>Staff accounts</h2></div><span class="portal-count">{{ $staffMembers->total() }} accounts</span></div>
        @forelse($staffMembers as $staffMember)<article class="portal-course-row"><span class="portal-course-mark">{{ mb_strtoupper(mb_substr($staffMember->name, 0, 1)) }}</span><div><h3>{{ $staffMember->name }}</h3><p>{{ $staffMember->email }}</p></div><span class="portal-status {{ $staffMember->status === 'active' ? 'is-published' : '' }}">{{ ucfirst($staffMember->status) }}</span><small class="portal-date">Joined {{ $staffMember->created_at->format('M j, Y') }}</small></article>@empty<div class="portal-empty"><h3>No staff accounts yet</h3><p>Create the first staff login and share its credentials securely with that staff member.</p><a class="button" href="{{ route('admin.staff.create') }}">Create staff login</a></div>@endforelse
        <footer class="portal-pagination">{{ $staffMembers->links() }}</footer>
    </section>
</section>
@endsection
