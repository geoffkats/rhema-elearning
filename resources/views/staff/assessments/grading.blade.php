@extends('layouts.portal')
@section('title', 'Written response grading — Rhema Bible College')
@section('workspace-title', 'Grading')
@section('content')
<section class="portal-page"><a class="back-link back-link-dark" href="{{ route('staff.assessments.index') }}">← Assessments</a><header class="portal-heading"><div><p class="eyebrow">Staff review</p><h1>Written response grading</h1><p>Review and score open-ended answers. Objective questions are already auto-graded.</p></div></header>
    @if(session('status'))<p class="portal-notice">{{ session('status') }}</p>@endif
    <section class="portal-panel"><div class="portal-panel-heading"><div><p class="eyebrow">Awaiting review</p><h2>Student submissions</h2></div><span class="portal-count">{{ $attempts->total() }} to grade</span></div>
        @forelse($attempts as $attempt)<article class="grade-submission"><div class="grade-submission-heading"><div><p class="course-meta">{{ $attempt->assessment->course->title }} · {{ $attempt->assessment->title }}</p><h3>{{ $attempt->user->name }}</h3></div><small>{{ $attempt->submitted_at?->format('M j, Y · g:i a') }}</small></div><form class="portal-form" method="POST" action="{{ route('staff.grading.store', $attempt) }}">@csrf
            @foreach($attempt->items()->where('type', 'short_answer')->whereNotNull('answer')->get() as $item)<article class="grade-answer"><p>{{ $item->prompt }}</p><blockquote>{{ $item->answer }}</blockquote>@if($item->correct_answers[0] ?? '')<small>Answer key: {{ $item->correct_answers[0] }}</small>@endif<div class="portal-form-grid"><label class="field">Score (max {{ $item->points }})<input type="number" name="grades[{{ $item->id }}]" min="0" max="{{ $item->points }}" step="0.25" required></label><label class="field">Feedback<textarea name="feedback[{{ $item->id }}]" rows="2" maxlength="2000"></textarea></label></div></article>@endforeach
            <button class="button button-small" type="submit">Save grading and release result</button>
        </form></article>@empty<div class="portal-empty"><h3>All caught up</h3><p>No written responses are waiting for review.</p></div>@endforelse
        <div class="portal-pagination">{{ $attempts->links() }}</div>
    </section>
</section>
@endsection
