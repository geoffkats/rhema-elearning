@extends('layouts.portal')
@section('title', 'Assessments — Rhema Bible College')
@section('workspace-title', 'Assessments')
@section('content')
<section class="portal-page"><a class="back-link back-link-dark" href="{{ route('staff.dashboard') }}">← Staff workspace</a><header class="portal-heading"><div><p class="eyebrow">Learning outcomes</p><h1>Quizzes and exams</h1><p>Build assessments from the shared question bank and review student submissions.</p></div><a class="button" href="{{ route('staff.assessments.create') }}">＋ Create assessment</a></header>
    @if(session('status'))<p class="portal-notice">{{ session('status') }}</p>@endif
    <div class="portal-shortcuts assessment-shortcuts"><a href="{{ route('staff.questions.index') }}"><span>01</span><strong>Question bank</strong><small>Write questions once and reuse them</small><b>→</b></a><a href="{{ route('staff.grading.index') }}"><span>02</span><strong>Written response grading</strong><small>Review answers that need staff marking</small><b>→</b></a><a href="{{ route('staff.results.index') }}"><span>03</span><strong>Learner results</strong><small>Review submitted quizzes and exams</small><b>→</b></a></div>
    <section class="portal-panel assessment-list-panel"><div class="portal-panel-heading"><div><p class="eyebrow">Assessment catalogue</p><h2>Published and draft assessments</h2></div><span class="portal-count">{{ $assessments->total() }} total</span></div>
        @forelse($assessments as $assessment)<article class="portal-course-row"><span class="portal-course-mark">{{ strtoupper(substr($assessment->kind, 0, 1)) }}</span><div><h3>{{ $assessment->title }}</h3><p>{{ $assessment->course->title }} · {{ $assessment->questions_count }} questions · {{ $assessment->attempts_count }} submissions</p></div><span class="portal-status {{ $assessment->is_published ? 'is-published' : '' }}">{{ $assessment->is_published ? 'Published' : 'Draft' }}</span><a class="text-link-green" href="{{ route('staff.assessments.edit', $assessment) }}">Edit →</a></article>@empty<div class="portal-empty"><h3>No assessments created yet</h3><p>Add questions to the bank, then assemble a quiz or exam.</p><a class="button button-small" href="{{ route('staff.assessments.create') }}">Create the first assessment</a></div>@endforelse
        <div class="portal-pagination">{{ $assessments->links() }}</div>
    </section>
</section>
@endsection
