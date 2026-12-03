@extends('layouts.portal')
@section('title', 'Assignment review — Rhema Bible College')
@section('workspace-title', 'Assignment review')
@section('content')
<section class="portal-page"><header class="portal-heading"><div><p class="eyebrow">Teaching workspace</p><h1>Assignment review</h1><p>Review student essays, reflections, reading responses and ministry applications.</p></div></header>
    @if(session('status'))<p class="portal-notice">{{ session('status') }}</p>@endif
    <section class="portal-panel"><div class="portal-panel-heading"><div><p class="eyebrow">Instructor inbox</p><h2>Waiting for feedback</h2></div><span class="portal-count">{{ $assignments->total() }} assignments</span></div>
        @forelse($assignments as $assignment)<a class="portal-course-row" href="{{ route('staff.assignments.review', $assignment) }}"><span class="portal-course-mark">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ $assignment->title }}</h3><p>{{ $assignment->course->title }} · {{ str_replace('_', ' ', ucfirst($assignment->kind)) }} · {{ $assignment->pending_submissions_count }} student{{ $assignment->pending_submissions_count === 1 ? '' : 's' }} waiting</p></div><span class="portal-status">Needs review</span><span class="text-link-green">Open →</span></a>@empty<div class="admin-table-empty"><strong>You’re all caught up.</strong><span>New student work will appear in this inbox.</span></div>@endforelse
        <div class="portal-pagination">{{ $assignments->links() }}</div>
    </section>
</section>
@endsection
