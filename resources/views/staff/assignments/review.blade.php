@extends('layouts.portal')
@section('title', 'Review submissions — Rhema Bible College')
@section('workspace-title', 'Assignment review')
@section('content')
<section class="portal-page assignment-review-page"><a class="back-link back-link-dark" href="{{ route('staff.courses.edit', $assignment->course) }}">← {{ $assignment->course->title }}</a>
    <header class="portal-heading"><div><p class="eyebrow">{{ $assignment->course->title }} · {{ str_replace('_', ' ', ucfirst($assignment->kind)) }}</p><h1>{{ $assignment->title }}</h1><p>{{ $submissionCount }} submitted · {{ number_format((float) $assignment->max_points, 0) }} points possible</p></div></header>
    @if(session('status'))<p class="portal-notice">{{ session('status') }}</p>@endif
    <section class="portal-panel"><div class="portal-panel-heading"><div><p class="eyebrow">Instructor workspace</p><h2>Student submissions</h2></div></div>
        @forelse($submissions as $submission)
            <article class="review-submission"><header><div><h3>{{ $submission->user->name }}</h3><p>{{ $submission->user->email }} · Submitted {{ $submission->submitted_at?->format('M j, Y · g:i A') }}</p></div>@if($submission->original_name)<a class="text-link-green" href="{{ route('staff.assignments.submissions.download', [$assignment, $submission]) }}">Download {{ $submission->original_name }} ↓</a>@endif</header>
                @if($submission->body)<div class="review-response">{{ $submission->body }}</div>@endif
                <form class="portal-form review-grade-form" method="POST" action="{{ route('staff.assignments.submissions.grade', [$assignment, $submission]) }}">@csrf
                    <label class="field">Score (out of {{ number_format((float) $assignment->max_points, 1) }})<input type="number" name="score" min="0" max="{{ $assignment->max_points }}" step="0.25" required>@error('score')<small>{{ $message }}</small>@enderror</label>
                    <label class="field">Feedback for the student<textarea name="feedback" rows="3" maxlength="5000" placeholder="Encouragement, strengths, and one next step."></textarea></label>
                    <button class="button button-small" type="submit">Return feedback</button>
                </form>
            </article>
        @empty<div class="admin-table-empty"><strong>No work is waiting for review.</strong><span>New student submissions will appear here.</span></div>@endforelse
        <div class="portal-pagination">{{ $submissions->links() }}</div>
    </section>
</section>
@endsection
