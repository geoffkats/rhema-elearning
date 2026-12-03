@extends('layouts.portal')
@section('title', 'Assessment history — Rhema Bible College')
@section('workspace-title', 'Assessment history')
@section('content')
<section class="portal-page"><a class="back-link back-link-dark" href="{{ route('student.dashboard') }}">← My learning</a><header class="portal-heading"><div><p class="eyebrow">My academic record</p><h1>Assessment history</h1><p>Review completed quizzes, exams and marks from your courses.</p></div></header>
    <section class="portal-panel"><div class="portal-panel-heading"><div><p class="eyebrow">Your submissions</p><h2>Recent results</h2></div><span class="portal-count">{{ $attempts->total() }} attempts</span></div>
        @forelse($attempts as $attempt)<a class="portal-course-row" href="{{ route('student.assessments.result', $attempt) }}"><span class="portal-course-mark">{{ strtoupper(substr($attempt->assessment->kind, 0, 1)) }}</span><div><h3>{{ $attempt->assessment->title }}</h3><p>{{ $attempt->assessment->course->title }} · {{ $attempt->submitted_at?->format('M j, Y') }}</p></div><span class="portal-status {{ $attempt->status === 'graded' ? 'is-published' : '' }}">{{ $attempt->status === 'pending_review' ? 'Awaiting review' : 'Graded' }}</span>@if($attempt->status === 'graded')<strong>{{ number_format((float) $attempt->score, 1) }} / {{ number_format((float) $attempt->points_possible, 1) }}</strong>@endif</a>@empty<div class="portal-empty"><h3>No results yet</h3><p>When you complete an assessment, your history and marks will appear here.</p></div>@endforelse
        <div class="portal-pagination">{{ $attempts->links() }}</div>
    </section>
</section>
@endsection
