@php
    $question = $question ?? null;
    $selectedType = old('type', $question?->type ?? 'single_choice');
    $selectedCourse = old('course_id', $question?->course_id);
    $existingOptions = old('options', $question?->options ?? ['', '']);
    $existingCorrect = old('correct_answers', $question?->correct_answers ?? []);
    if (old('correct_answer') !== null) {
        $existingCorrect = [(int) old('correct_answer')];
    }
    $answerKey = old('answer_key', $question?->type === 'short_answer' ? ($question->correct_answers[0] ?? '') : '');
    $scriptureReference = old('scripture_reference', $question?->scripture_reference);
    $bibleTranslation = old('bible_translation', $question?->bible_translation);
    $scripturePassage = old('scripture_passage', $question?->scripture_passage);
    $explanation = old('explanation', $question?->explanation);
    $hasOptionalDetails = filled($scriptureReference) || filled($bibleTranslation) || filled($scripturePassage) || filled($explanation);
    $translations = ['ESV', 'NIV', 'KJV', 'NKJV', 'NLT', 'CSB', 'NASB', 'AMP', 'Other'];
@endphp
<div class="qb-form" data-question-form data-initial-type="{{ $selectedType }}">
    <label class="field">
        <span>Question text</span>
        <textarea name="prompt" rows="4" required maxlength="8000" placeholder="Write the question exactly as students should see it">{{ old('prompt', $question?->prompt) }}</textarea>
        @error('prompt')<small>{{ $message }}</small>@enderror
    </label>

    <div class="qb-form-row">
        <label class="field">
            <span>Question type</span>
            <select name="type" data-question-type>
                <option value="single_choice" @selected($selectedType === 'single_choice')>Single choice</option>
                <option value="multiple_choice" @selected($selectedType === 'multiple_choice')>Multiple choice</option>
                <option value="true_false" @selected($selectedType === 'true_false')>True / false</option>
                <option value="short_answer" @selected($selectedType === 'short_answer')>Written</option>
            </select>
        </label>
        <label class="field">
            <span>Course</span>
            <select name="course_id">
                <option value="">Shared across courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" @selected((string) $selectedCourse === (string) $course->id)>{{ $course->title }}</option>
                @endforeach
            </select>
        </label>
        <label class="field qb-points-field">
            <span>Points</span>
            <input name="points" type="number" min="0.25" max="100" step="0.25" required value="{{ old('points', $question?->points ?? 1) }}">
        </label>
    </div>

    <div class="qb-choices" data-question-choices>
        <div class="qb-choices-head">
            <div>
                <strong>Answers</strong>
                <p data-choices-help>Mark the correct answer.</p>
            </div>
            <button class="button button-light button-small" type="button" data-add-choice>+ Add option</button>
        </div>
        <div class="qb-choice-list" data-choice-list
             data-options='@json(array_values($existingOptions ?? []))'
             data-correct='@json(array_values(array_map("intval", (array) $existingCorrect)))'></div>
    </div>

    <label class="field qb-written-field" data-written-field hidden>
        <span>Grading guide / expected answer</span>
        <textarea name="answer_key" rows="3" maxlength="1000" placeholder="Optional notes for whoever grades this by hand">{{ $answerKey }}</textarea>
        <small>Students will not see this. Leave blank if staff will grade freely.</small>
    </label>

    <details class="qb-optional" data-optional-details @if($hasOptionalDetails) open @endif>
        <summary>
            <span class="qb-optional-toggle"><span class="qb-optional-closed">+</span><span class="qb-optional-open">−</span> Bible verse &amp; grading notes</span>
            <span class="qb-optional-hint">Optional</span>
        </summary>
        <div class="qb-optional-body">
            <div class="qb-form-row qb-form-row-2">
                <label class="field">
                    <span>Scripture reference</span>
                    <input name="scripture_reference" maxlength="160" value="{{ $scriptureReference }}" placeholder="2 Timothy 3:16–17">
                </label>
                <label class="field">
                    <span>Bible version</span>
                    <select name="bible_translation">
                        <option value="">Choose a translation</option>
                        @foreach($translations as $translation)
                            <option value="{{ $translation }}" @selected((string) $bibleTranslation === $translation)>{{ $translation }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label class="field">
                <span>Scripture passage text</span>
                <textarea name="scripture_passage" rows="4" maxlength="10000" placeholder="Paste the verse or short passage to show with the question (optional)">{{ $scripturePassage }}</textarea>
            </label>
            <label class="field">
                <span>Explanation shown after grading</span>
                <textarea name="explanation" rows="3" maxlength="5000" placeholder="A short note students can read once the question is marked">{{ $explanation }}</textarea>
            </label>
        </div>
    </details>
</div>
