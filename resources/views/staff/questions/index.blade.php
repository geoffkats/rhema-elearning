@extends('layouts.portal')
@section('title', 'Question bank — Rhema Bible College')
@section('workspace-title', 'Question bank')
@section('content')
@php
    $typeLabels = [
        'single_choice' => 'Single choice',
        'multiple_choice' => 'Multiple choice',
        'true_false' => 'True / false',
        'short_answer' => 'Written',
    ];
@endphp
<section class="question-bank" data-question-bank @if($errors->any() && old('prompt') !== null && old('questions') === null) data-open-add @endif>
    <header class="qb-hero">
        <div>
            <p class="eyebrow">Teaching tools</p>
            <h1>Question library</h1>
            <p>Write once, reuse across course quizzes and exams. Correct answers stay private from students.</p>
        </div>
        <div class="qb-hero-actions">
            <button class="button" type="button" data-qb-open="question-drawer">+ Add question</button>
            <button class="button button-light" type="button" data-qb-open="pdf-modal">Import from PDF</button>
        </div>
    </header>

    @if(session('status'))
        <p class="portal-notice qb-notice">{{ session('status') }}</p>
    @endif
    @if($errors->any())
        <div class="portal-notice portal-notice-muted qb-notice" role="alert"><strong>Some details need attention:</strong> {{ $errors->first() }}</div>
    @endif

    <form class="qb-toolbar" method="GET" action="{{ route('staff.questions.index') }}">
        <label class="field qb-search">
            <span class="sr-only">Search questions</span>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search prompts or Bible references">
        </label>
        <label class="field">
            <span class="sr-only">Course</span>
            <select name="course_id">
                <option value="">All courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" @selected((string) $filters['course_id'] === (string) $course->id)>{{ $course->title }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">
            <span class="sr-only">Question type</span>
            <select name="type">
                <option value="">All types</option>
                @foreach($typeLabels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="button button-light" type="submit">Filter</button>
    </form>

    <div class="qb-library-meta">
        <strong>{{ $questions->total() }}</strong>
        <span>{{ \Illuminate\Support\Str::plural('question', $questions->total()) }} in this view</span>
    </div>

    <div class="qb-library">
        @forelse($questions as $question)
            @php
                $assessmentCount = (int) $question->assessments_count;
                $correct = collect($question->correct_answers ?? [])->map(fn ($value) => is_numeric($value) ? (int) $value : $value);
            @endphp
            <article class="qb-card">
                <header class="qb-card-head">
                    <div class="qb-card-badges">
                        <span class="qb-pill qb-pill-type">{{ $typeLabels[$question->type] ?? str_replace('_', ' ', $question->type) }}</span>
                        <span class="qb-pill qb-pill-points">{{ rtrim(rtrim(number_format((float) $question->points, 2, '.', ''), '0'), '.') }} {{ \Illuminate\Support\Str::plural('point', (float) $question->points) }}</span>
                        @if($question->scripture_reference)
                            <span class="qb-pill qb-pill-ref">{{ $question->scripture_reference }}@if($question->bible_translation) · {{ $question->bible_translation }}@endif</span>
                        @endif
                    </div>
                    <div class="qb-card-actions">
                        <a class="text-link-green" href="{{ route('staff.questions.edit', $question) }}">Edit</a>
                        @if($assessmentCount === 0)
                            <form method="POST" action="{{ route('staff.questions.destroy', $question) }}" onsubmit="return confirm('Delete this question from the bank?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-button-danger" type="submit">Delete</button>
                            </form>
                        @endif
                    </div>
                </header>
                <h2>{{ $question->prompt }}</h2>
                <p class="qb-card-meta">{{ $question->course?->title ?? 'Shared question' }} · Used in {{ $assessmentCount }} {{ \Illuminate\Support\Str::plural('assessment', $assessmentCount) }}</p>

                @if($question->type === 'short_answer')
                    <div class="qb-written-key">
                        <span>Expected response</span>
                        <strong>{{ $question->correct_answers[0] ?: 'Manual grading' }}</strong>
                    </div>
                @elseif(is_array($question->options))
                    <ul class="qb-options">
                        @foreach($question->options as $optionIndex => $option)
                            @php $isCorrect = $correct->contains($optionIndex); @endphp
                            <li class="{{ $isCorrect ? 'is-correct' : '' }}">
                                @if($isCorrect)
                                    <span class="qb-check" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m5 13 4 4L19 7"/></svg>
                                    </span>
                                @endif
                                <span>{{ $option }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>
        @empty
            <div class="qb-empty">
                <h2>Your question library is ready</h2>
                <p>Add a question manually or import a set from study notes in PDF form.</p>
                <div class="qb-hero-actions">
                    <button class="button" type="button" data-qb-open="question-drawer">+ Add question</button>
                    <button class="button button-light" type="button" data-qb-open="pdf-modal">Import from PDF</button>
                </div>
            </div>
        @endforelse
    </div>

    <div class="portal-pagination">{{ $questions->links() }}</div>

    <div class="qb-scrim" data-qb-scrim hidden></div>

    <aside class="qb-drawer" id="question-drawer" data-qb-drawer="question-drawer" hidden aria-hidden="true">
        <div class="qb-drawer-head">
            <div>
                <p class="eyebrow">Question bank</p>
                <h2>Add question</h2>
            </div>
            <button type="button" class="cb-drawer-close" data-qb-close aria-label="Close">×</button>
        </div>
        <form class="portal-form cb-form qb-drawer-form" method="POST" action="{{ route('staff.questions.store') }}">
            @csrf
            <div class="qb-drawer-body">
                @include('staff.questions._form', ['courses' => $courses])
            </div>
            <div class="qb-drawer-actions">
                <button class="button button-light" type="button" data-qb-close>Cancel</button>
                <button class="button" type="submit">Save question</button>
            </div>
        </form>
    </aside>

    <div class="qb-modal" id="pdf-modal" data-qb-drawer="pdf-modal" hidden aria-hidden="true">
        <div class="qb-modal-dialog">
            <div class="qb-drawer-head">
                <div>
                    <p class="eyebrow">AI import</p>
                    <h2>Import from PDF</h2>
                </div>
                <button type="button" class="cb-drawer-close" data-qb-close aria-label="Close">×</button>
            </div>

            <form class="portal-form cb-form" method="POST" action="{{ route('staff.questions.import.preview') }}" data-pdf-preview-form>
                @csrf
                <label class="field">PDF file
                    <span class="file-field" data-file-field>
                        <input name="pdf" type="file" required accept=".pdf,application/pdf" data-file-input>
                        <span class="file-field-ui" aria-hidden="true">
                            <span class="file-field-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 16V7m0 0 3.5 3.5M12 7 8.5 10.5"/><path d="M5 16.5V18a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-1.5"/></svg>
                            </span>
                            <span class="file-field-copy">
                                <strong data-file-label>Choose a PDF</strong>
                                <small>Study notes or an existing question sheet · up to 10 MB</small>
                            </span>
                            <span class="file-field-action">Browse</span>
                        </span>
                    </span>
                </label>
                <div class="cb-form-grid">
                    <label class="field">Course
                        <select name="course_id">
                            <option value="">Shared question bank</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">Question count
                        <select name="count">
                            <option value="5">5 questions</option>
                            <option value="10" selected>10 questions</option>
                            <option value="15">15 questions</option>
                        </select>
                    </label>
                </div>
                <label class="field">Mode
                    <select name="mode">
                        <option value="generate">Generate new questions from notes</option>
                        <option value="extract">Extract existing questions</option>
                    </select>
                </label>
                <p class="qb-modal-status" data-pdf-status hidden></p>
                <button class="button" type="submit" data-pdf-preview-submit>Generate preview</button>
            </form>

            <form class="portal-form cb-form qb-staging" method="POST" action="{{ route('staff.questions.import.store') }}" data-pdf-import-form hidden>
                @csrf
                <input type="hidden" name="course_id" data-pdf-course-id value="">
                <div class="qb-staging-head">
                    <div>
                        <strong>Review generated questions</strong>
                        <p>Edit wording, uncheck anything you do not want, then import the rest.</p>
                    </div>
                    <span data-pdf-count>0 selected</span>
                </div>
                <div class="qb-staging-list" data-pdf-staging-list></div>
                <div class="qb-drawer-actions">
                    <button class="button button-light" type="button" data-qb-close>Cancel</button>
                    <button class="button" type="submit" data-pdf-import-submit>Import selected</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
