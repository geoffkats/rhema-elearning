@extends('layouts.portal')
@section('title', $assignment->title.' — '.$course->title)
@section('workspace-title', 'Assignment')
@section('content')
<section class="portal-page assignment-page">
    <a class="back-link back-link-dark" href="{{ route('student.courses.show', $course) }}#assignments">← {{ $course->title }}</a>
    <header class="portal-heading"><div><p class="eyebrow">{{ str_replace('_', ' ', ucfirst($assignment->kind)) }} · {{ $course->title }}</p><h1>{{ $assignment->title }}</h1><p>{{ $assignment->due_at ? 'Due '.$assignment->due_at->format('l, j F Y · g:i A') : 'Self-paced course activity' }} · {{ number_format((float) $assignment->max_points, 0) }} points</p></div></header>
    @if(session('status'))<p class="portal-notice">{{ session('status') }}</p>@endif
    <div class="assignment-layout"><article class="portal-panel assignment-instructions"><p class="eyebrow">Assignment brief</p><h2>Instructions</h2><div class="assignment-body">{{ $assignment->instructions }}</div></article>
        <section class="portal-panel assignment-submit-panel"><p class="eyebrow">Your work</p>
            @if($submission?->status === 'graded')
                <div class="assignment-graded"><span>GRADED</span><strong>{{ number_format((float) $submission->score, 1) }} <small>/ {{ number_format((float) $assignment->max_points, 1) }}</small></strong><p>Returned {{ $submission->graded_at?->format('M j, Y') }}</p></div>
                @if($submission->feedback)<div class="assignment-feedback"><strong>Instructor feedback</strong><p>{{ $submission->feedback }}</p></div>@endif
            @elseif($submission?->status === 'submitted')
                <div class="portal-notice portal-notice-muted">Submitted {{ $submission->submitted_at?->format('M j, Y · g:i A') }}. Your instructor will review your work.</div>
                @if($submission->original_name)<p class="assignment-file-name">Attached document · <a class="text-link-green" href="{{ route('student.assignments.submissions.download', [$course, $assignment]) }}">{{ $submission->original_name }} ↓</a></p>@endif
                <p class="assignment-help">You may update your submission until it has been graded.</p>
            @else
                <p>Write your reflection or ministry application below, or attach a document. Accepted formats: PDF, Word or text, up to 20 MB.</p>
            @endif
            @if($submission?->status !== 'graded')
                <form class="portal-form" method="POST" enctype="multipart/form-data" action="{{ route('student.assignments.submit', [$course, $assignment]) }}">@csrf
                    <label class="field">Written response<textarea name="body" rows="9" maxlength="20000" placeholder="Develop your response with Scripture, reflection, and practical application.">{{ old('body', $submission?->body) }}</textarea>@error('body')<small>{{ $message }}</small>@enderror</label>
                    <label class="field">Attach a document
                        <span class="file-field" data-file-field>
                            <input name="file" type="file" accept=".pdf,.doc,.docx,.txt" data-file-input>
                            <span class="file-field-ui" aria-hidden="true">
                                <span class="file-field-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 16V7m0 0 3.5 3.5M12 7 8.5 10.5"/><path d="M5 16.5V18a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-1.5"/></svg>
                                </span>
                                <span class="file-field-copy">
                                    <strong data-file-label>Choose a file</strong>
                                    <small>PDF, Word or text · up to 20 MB</small>
                                </span>
                                <span class="file-field-action">Browse</span>
                            </span>
                        </span>
                        @error('file')<small>{{ $message }}</small>@enderror
                    </label>
                    <button class="button" type="submit">{{ $submission?->status === 'submitted' ? 'Update submission' : 'Submit assignment' }} <span aria-hidden="true">→</span></button>
                </form>
            @endif
        </section>
    </div>
</section>
@endsection
