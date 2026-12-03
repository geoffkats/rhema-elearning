@extends('layouts.portal')
@section('title', 'Learner results — Rhema Bible College')
@section('workspace-title', 'Learner results')
@section('content')
<section class="portal-page">
    <a class="back-link back-link-dark" href="{{ route('staff.assessments.index') }}">← Quizzes and exams</a>
    <header class="portal-heading">
        <div><p class="eyebrow">Academic progress</p><h1>Learner results</h1><p>Review submitted quizzes and exams across college courses.</p></div>
        <a class="button button-light" href="{{ route('staff.grading.index') }}">Open grading queue <span aria-hidden="true">→</span></a>
    </header>
    <section class="portal-panel">
        <div class="portal-panel-heading">
            <div><p class="eyebrow">Submissions</p><h2>Recent assessment results</h2></div>
            <span class="portal-count">{{ $attempts->total() }} submissions</span>
        </div>
        @forelse($attempts as $attempt)
            @php($percentage = (float) $attempt->points_possible > 0 ? round(((float) $attempt->score / (float) $attempt->points_possible) * 100) : null)
            <article class="portal-course-row">
                <span class="portal-course-mark">{{ strtoupper(substr($attempt->assessment->kind, 0, 1)) }}</span>
                <div>
                    <h3>{{ $attempt->user->name }}</h3>
                    <p>{{ $attempt->assessment->course->title }} · {{ $attempt->assessment->title }} · Attempt {{ $attempt->attempt_number }}</p>
                </div>
                <span class="portal-status {{ $attempt->status === 'graded' ? 'is-published' : '' }}">{{ $attempt->status === 'pending_review' ? 'Awaiting review' : 'Graded' }}</span>
                <strong class="result-score">
                    @if($attempt->status === 'graded')
                        {{ $percentage }}% · {{ number_format((float) $attempt->score, 1) }}/{{ number_format((float) $attempt->points_possible, 1) }}
                    @else
                        {{ number_format((float) $attempt->score, 1) }} objective pts
                    @endif
                </strong>
                <small class="portal-date">{{ $attempt->submitted_at?->format('M j, Y') }}</small>
            </article>
        @empty
            <div class="portal-empty"><h3>No submissions yet</h3><p>Student quiz and exam submissions will appear here after they are turned in.</p></div>
        @endforelse
        <div class="portal-pagination">{{ $attempts->links() }}</div>
    </section>
</section>
@endsection
