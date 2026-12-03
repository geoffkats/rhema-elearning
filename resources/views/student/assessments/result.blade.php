@extends('layouts.portal')
@section('title', 'Assessment result — Rhema Bible College')
@section('workspace-title', 'Assessment result')
@section('content')
<section class="portal-page portal-page-narrow"><a class="back-link back-link-dark" href="{{ route('student.assessments.show', [$attempt->assessment->course, $attempt->assessment]) }}">← {{ $attempt->assessment->title }}</a><header class="portal-heading"><div><p class="eyebrow">{{ strtoupper($attempt->assessment->kind) }} · {{ $attempt->assessment->course->title }}</p><h1>Your result</h1><p>Attempt {{ $attempt->attempt_number }} · Submitted {{ $attempt->submitted_at?->format('M j, Y · g:i a') }}</p></div></header>
    @if($attempt->status === 'pending_review')
        <section class="portal-panel result-summary result-pending">
            <p class="eyebrow">Submitted for review</p>
            <h2>Your written responses are being reviewed.</h2>
            <p>Your objective questions have been scored. Final marks will be released after the staff review.</p>
            <strong>{{ number_format((float) $attempt->score, 1) }} <small>objective points so far</small></strong>
        </section>
    @else
        <section class="portal-panel result-summary">
            <p class="eyebrow">{{ $percentage >= $attempt->assessment->pass_percent ? 'Well done · Passed' : 'Keep studying · Not passed yet' }}</p>
            <h2>{{ $percentage }}%</h2>
            <p>{{ number_format((float) $attempt->score, 1) }} out of {{ number_format((float) $attempt->points_possible, 1) }} points · Passing score {{ $attempt->assessment->pass_percent }}%</p>
        </section>
    @endif
    @if($attempt->assessment->show_feedback && $attempt->status === 'graded')
        <section class="portal-panel result-review">
            <div class="portal-panel-heading"><div><p class="eyebrow">Review and reflect</p><h2>Question feedback</h2></div></div>
            @foreach($attempt->items as $item)
                <article class="result-item">
                    <h3>{{ $loop->iteration }}. {{ $item->prompt }}</h3>
                    <p class="result-answer-label">Your answer</p>
                    <p>{{ $item->type === 'short_answer' ? ($item->answer ?: 'No response') : collect($item->selected_options ?? [])->map(fn ($index) => $item->options[$index] ?? '')->implode(', ') }}</p>
                    <span class="portal-status {{ (float) $item->awarded_points >= (float) $item->points ? 'is-published' : '' }}">{{ number_format((float) ($item->awarded_points ?? 0), 1) }} / {{ number_format((float) $item->points, 1) }} points</span>
                    @if($item->feedback)<p class="result-feedback">{{ $item->feedback }}</p>@endif
                    @if($item->explanation)<p class="result-feedback">{{ $item->explanation }}</p>@endif
                </article>
            @endforeach
        </section>
    @endif
    <div class="builder-actions"><a class="button" href="{{ route('student.courses.show', $attempt->assessment->course) }}">Back to course</a><a class="button button-light" href="{{ route('student.assessments.history') }}">View assessment history</a></div>
</section>
@endsection
