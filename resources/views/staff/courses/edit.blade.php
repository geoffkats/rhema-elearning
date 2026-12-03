@extends('layouts.portal')
@section('title', $course->title.' — Course builder')
@section('workspace-title', 'Course builder')
@section('content')
@php
    $moduleCount = $course->modules->count();
    $lessonCount = $course->modules->sum(fn ($module) => $module->lessons->count());
    $assessmentCount = $course->assessments->count();
    $assignmentCount = $course->assignments->count();
    $sessionCount = $course->sessions->count();
    $discussionCount = $course->discussions->count();
@endphp
<section class="course-builder" data-course-builder>
    <header class="cb-hero">
        <div class="cb-hero-copy">
            <div class="cb-status-row">
                <span class="cb-status {{ $course->is_published ? 'is-live' : 'is-draft' }}">{{ $course->is_published ? 'Published' : 'Draft' }}</span>
                <span class="cb-meta">{{ $course->level }}@if($course->duration_label) · {{ $course->duration_label }}@endif</span>
            </div>
            <h1>{{ $course->title }}</h1>
            <p>{{ $course->summary }}</p>
        </div>
        <div class="cb-hero-actions">
            @if($course->is_published)
                <a class="button button-light" href="{{ route('courses.show', $course) }}" target="_blank" rel="noopener">Preview course</a>
            @endif
            <a class="button button-light" href="{{ route('staff.dashboard') }}">All courses</a>
        </div>
    </header>

    @if(session('status'))
        <p class="portal-notice cb-notice">{{ session('status') }}</p>
    @endif
    @if($errors->any())
        <div class="portal-notice portal-notice-muted cb-notice" role="alert"><strong>Some details need attention:</strong> {{ $errors->first() }}</div>
    @endif

    <div class="cb-stats">
        <div><strong>{{ $moduleCount }}</strong><span>{{ \Illuminate\Support\Str::plural('module', $moduleCount) }}</span></div>
        <div><strong>{{ $lessonCount }}</strong><span>{{ \Illuminate\Support\Str::plural('lesson', $lessonCount) }}</span></div>
        <div><strong>{{ $assessmentCount + $assignmentCount }}</strong><span>assessments</span></div>
        <div><strong>{{ $sessionCount }}</strong><span>{{ \Illuminate\Support\Str::plural('live session', $sessionCount) }}</span></div>
    </div>

    <nav class="cb-tabs" role="tablist" aria-label="Course builder sections">
        <button type="button" class="cb-tab is-active" role="tab" id="cb-tab-overview" aria-controls="cb-panel-overview" aria-selected="true" data-cb-tab="overview">Overview</button>
        <button type="button" class="cb-tab" role="tab" id="cb-tab-curriculum" aria-controls="cb-panel-curriculum" aria-selected="false" data-cb-tab="curriculum">Curriculum <em>{{ $moduleCount }}</em></button>
        <button type="button" class="cb-tab" role="tab" id="cb-tab-assessments" aria-controls="cb-panel-assessments" aria-selected="false" data-cb-tab="assessments">Assessments <em>{{ $assessmentCount + $assignmentCount }}</em></button>
        <button type="button" class="cb-tab" role="tab" id="cb-tab-engage" aria-controls="cb-panel-engage" aria-selected="false" data-cb-tab="engage">Live &amp; announcements</button>
        @if($discussionCount > 0)
            <button type="button" class="cb-tab" role="tab" id="cb-tab-mentorship" aria-controls="cb-panel-mentorship" aria-selected="false" data-cb-tab="mentorship">Mentorship <em>{{ $discussionCount }}</em></button>
        @endif
    </nav>

    <div class="cb-workspace">
        <section class="cb-panel is-active" role="tabpanel" id="cb-panel-overview" aria-labelledby="cb-tab-overview" data-cb-panel="overview">
            <div class="cb-panel-head">
                <div>
                    <p class="eyebrow">Course settings</p>
                    <h2>Overview</h2>
                    <p>Title, catalogue copy, level and publish state. Saving here updates the course page students see.</p>
                </div>
            </div>
            <form class="portal-form cb-form" method="POST" action="{{ route('staff.courses.update', $course) }}" data-cb-slug-form>
                @csrf
                @method('PUT')
                <div class="cb-form-grid">
                    <label class="field">Course title
                        <input name="title" required maxlength="180" value="{{ old('title', $course->title) }}" data-cb-slug-source>
                        @error('title')<small>{{ $message }}</small>@enderror
                    </label>
                    <label class="field">URL slug
                        <input name="slug" required maxlength="180" value="{{ old('slug', $course->slug) }}" data-cb-slug-target>
                        <small>Auto-filled from the title. Edit only if you need a custom URL.</small>
                        @error('slug')<small>{{ $message }}</small>@enderror
                    </label>
                    <label class="field cb-span-2">Short description
                        <textarea name="summary" required maxlength="280" rows="3">{{ old('summary', $course->summary) }}</textarea>
                        @error('summary')<small>{{ $message }}</small>@enderror
                    </label>
                    <label class="field cb-span-2">Full description
                        <textarea name="description" rows="7">{{ old('description', $course->description) }}</textarea>
                        @error('description')<small>{{ $message }}</small>@enderror
                    </label>
                    <label class="field">Level
                        <input name="level" required maxlength="60" value="{{ old('level', $course->level) }}">
                    </label>
                    <label class="field">Duration label
                        <input name="duration_label" maxlength="80" value="{{ old('duration_label', $course->duration_label) }}">
                    </label>
                </div>
                <div class="cb-sticky-bar">
                    <label class="check-field"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $course->is_published))> Published and visible in the catalogue</label>
                    <button class="button" type="submit">Save overview</button>
                </div>
            </form>
        </section>

        <section class="cb-panel" role="tabpanel" id="cb-panel-curriculum" aria-labelledby="cb-tab-curriculum" data-cb-panel="curriculum" hidden>
            <div class="cb-panel-head">
                <div>
                    <p class="eyebrow">Learning path</p>
                    <h2>Curriculum</h2>
                    <p>Modules hold lessons. Add content from the module row — forms open in a side panel so the outline stays readable.</p>
                </div>
                <button class="button" type="button" data-cb-open="module-drawer">Add module</button>
            </div>

            @forelse($course->modules as $module)
                @php $lessonsInModule = $module->lessons->count(); @endphp
                <article class="cb-module {{ $loop->first ? 'is-open' : '' }}" data-cb-accordion>
                    <header class="cb-module-head">
                        <button type="button" class="cb-module-toggle" data-cb-accordion-toggle aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                            <span class="cb-module-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="cb-module-title">
                                <strong>{{ $module->title }}</strong>
                                <small>{{ $lessonsInModule }} {{ \Illuminate\Support\Str::plural('lesson', $lessonsInModule) }}</small>
                            </span>
                            <span class="cb-chevron" aria-hidden="true"></span>
                        </button>
                        <button class="button button-light button-small" type="button" data-cb-open="lesson-drawer" data-module-id="{{ $module->id }}" data-module-title="{{ $module->title }}" data-action="{{ route('staff.courses.lessons.store', [$course, $module]) }}">Add lesson</button>
                    </header>
                    <div class="cb-module-body" @unless($loop->first) hidden @endunless>
                        @forelse($module->lessons as $lesson)
                            <div class="cb-lesson">
                                <div class="cb-lesson-main">
                                    <strong>{{ $lesson->title }}</strong>
                                    <div class="cb-lesson-meta">
                                        @if($lesson->duration_minutes)
                                            <span>{{ $lesson->duration_minutes }} min</span>
                                        @endif
                                        @if($lesson->is_preview)
                                            <span class="cb-badge">Preview</span>
                                        @endif
                                        @if($lesson->resources->isNotEmpty())
                                            <span>{{ $lesson->resources->count() }} {{ \Illuminate\Support\Str::plural('resource', $lesson->resources->count()) }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button class="button button-light button-small" type="button" data-cb-open="resource-drawer" data-lesson-title="{{ $lesson->title }}" data-action="{{ route('staff.courses.resources.store', [$course, $lesson]) }}">Add resource</button>
                            </div>
                            @foreach($lesson->resources as $resource)
                                <div class="cb-resource">
                                    <span>{{ $resource->title }} · {{ number_format($resource->file_size / 1024) }} KB</span>
                                    <small>{{ $resource->original_name }}</small>
                                </div>
                            @endforeach
                        @empty
                            <p class="cb-empty">No lessons in this module yet.</p>
                        @endforelse
                    </div>
                </article>
            @empty
                <div class="cb-empty-state">
                    <p>Start the learning path with your first module.</p>
                    <button class="button" type="button" data-cb-open="module-drawer">Add module</button>
                </div>
            @endforelse
        </section>

        <section class="cb-panel" role="tabpanel" id="cb-panel-assessments" aria-labelledby="cb-tab-assessments" data-cb-panel="assessments" hidden>
            <div class="cb-split">
                <div class="cb-card">
                    <div class="cb-panel-head">
                        <div>
                            <p class="eyebrow">Quizzes &amp; exams</p>
                            <h2>Assessments</h2>
                            <p>Build from the question bank, then attach to this course.</p>
                        </div>
                        <a class="button button-small" href="{{ route('staff.assessments.create') }}">Build assessment</a>
                    </div>
                    <div class="cb-list">
                        @forelse($course->assessments as $assessment)
                            <a class="cb-list-row" href="{{ route('staff.assessments.edit', $assessment) }}">
                                <span>
                                    <b>{{ strtoupper($assessment->kind) }}</b>
                                    {{ $assessment->title }}
                                </span>
                                <small class="cb-badge {{ $assessment->is_published ? 'is-live' : 'is-draft' }}">{{ $assessment->is_published ? 'Published' : 'Draft' }}</small>
                            </a>
                        @empty
                            <p class="cb-empty">No quizzes or exams on this course yet.</p>
                        @endforelse
                    </div>
                    <div class="cb-card-foot">
                        <a class="text-link-green" href="{{ route('staff.questions.index') }}">Open question bank →</a>
                    </div>
                </div>

                <div class="cb-card">
                    <div class="cb-panel-head">
                        <div>
                            <p class="eyebrow">Written work</p>
                            <h2>Assignments</h2>
                            <p>Essays, reflections and ministry application tasks.</p>
                        </div>
                    </div>
                    <form class="portal-form cb-form" method="POST" action="{{ route('staff.courses.assignments.store', $course) }}">
                        @csrf
                        <label class="field">Assignment title
                            <input name="title" required maxlength="180">
                        </label>
                        <label class="field">Activity type
                            <select name="kind" required>
                                <option value="essay">Essay</option>
                                <option value="reflection">Reflection</option>
                                <option value="ministry_application">Ministry application</option>
                                <option value="reading_response">Reading response</option>
                            </select>
                        </label>
                        <label class="field">Instructions
                            <textarea name="instructions" rows="5" required maxlength="20000"></textarea>
                            <small>Include expected length, scripture references and submission guidance.</small>
                        </label>
                        <div class="cb-form-grid">
                            <label class="field">Due date
                                <input name="due_at" type="datetime-local">
                            </label>
                            <label class="field">Points
                                <input name="max_points" type="number" min="1" max="10000" value="100" required>
                            </label>
                        </div>
                        <label class="check-field"><input type="checkbox" name="is_published" value="1" checked> Publish to enrolled students</label>
                        <button class="button button-small" type="submit">Add assignment</button>
                    </form>
                    <div class="cb-list cb-list-tight">
                        @forelse($course->assignments as $assignment)
                            <div class="cb-list-row is-static">
                                <span>{{ $assignment->title }} · {{ $assignment->is_published ? 'Published' : 'Draft' }}</span>
                                <a class="text-link-green" href="{{ route('staff.assignments.review', $assignment) }}">{{ $assignment->pending_submissions_count }} to review →</a>
                            </div>
                        @empty
                            <p class="cb-empty">No assignments yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        <section class="cb-panel" role="tabpanel" id="cb-panel-engage" aria-labelledby="cb-tab-engage" data-cb-panel="engage" hidden>
            <div class="cb-split">
                <div class="cb-card">
                    <div class="cb-panel-head">
                        <div>
                            <p class="eyebrow">Blended learning</p>
                            <h2>Live class schedule</h2>
                            <p>Meeting links and optional recordings for online teaching.</p>
                        </div>
                    </div>
                    <form class="portal-form cb-form" method="POST" action="{{ route('staff.courses.sessions.store', $course) }}">
                        @csrf
                        <label class="field">Session title
                            <input name="title" required maxlength="180">
                        </label>
                        <label class="field">Session details
                            <textarea name="description" rows="2" maxlength="3000"></textarea>
                        </label>
                        <label class="field">Meeting link
                            <input name="meeting_url" type="url" required maxlength="2048" inputmode="url">
                        </label>
                        <label class="field">Recording link
                            <input name="recording_url" type="url" inputmode="url">
                            <small>Optional — add after the class if you publish a recording.</small>
                        </label>
                        <div class="cb-form-grid">
                            <label class="field">Starts at
                                <input name="starts_at" type="datetime-local" required>
                            </label>
                            <label class="field">Duration (minutes)
                                <input name="duration_minutes" type="number" min="1" max="600">
                            </label>
                        </div>
                        <button class="button button-small" type="submit">Schedule session</button>
                    </form>
                    <div class="cb-list cb-list-tight">
                        @forelse($course->sessions as $session)
                            <div class="cb-list-row is-static">
                                <span>{{ $session->title }}</span>
                                <small>{{ $session->starts_at->format('M j, Y · g:i A') }}</small>
                            </div>
                        @empty
                            <p class="cb-empty">No live sessions scheduled.</p>
                        @endforelse
                    </div>
                </div>

                <div class="cb-card">
                    <div class="cb-panel-head">
                        <div>
                            <p class="eyebrow">Learner updates</p>
                            <h2>Announcements</h2>
                            <p>Post guidance that enrolled students see in their course workspace.</p>
                        </div>
                    </div>
                    <form class="portal-form cb-form" method="POST" action="{{ route('staff.courses.announcements.store', $course) }}">
                        @csrf
                        <label class="field">Title
                            <input name="title" required maxlength="180">
                        </label>
                        <label class="field">Message
                            <textarea name="body" rows="4" required></textarea>
                        </label>
                        <label class="check-field"><input type="checkbox" name="publish_now" value="1" checked> Publish to enrolled students now</label>
                        <button class="button button-small" type="submit">Post announcement</button>
                    </form>
                    <div class="cb-list cb-list-tight">
                        @forelse($course->announcements->sortByDesc('created_at')->take(6) as $announcement)
                            <div class="cb-list-row is-static">
                                <span>{{ $announcement->title }}</span>
                                <small class="cb-badge {{ $announcement->published_at ? 'is-live' : 'is-draft' }}">{{ $announcement->published_at ? 'Published' : 'Draft' }}</small>
                            </div>
                        @empty
                            <p class="cb-empty">No announcements yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        @if($discussionCount > 0)
            <section class="cb-panel" role="tabpanel" id="cb-panel-mentorship" aria-labelledby="cb-tab-mentorship" data-cb-panel="mentorship" hidden>
                <div class="cb-panel-head">
                    <div>
                        <p class="eyebrow">Student voice</p>
                        <h2>Discussion &amp; mentorship</h2>
                        <p>Respond to course questions and private mentor requests.</p>
                    </div>
                </div>
                <div class="cb-threads">
                    @foreach($course->discussions as $thread)
                        <article class="cb-thread">
                            <header>
                                <strong>{{ $thread->title ?: 'Discussion' }}</strong>
                                <span>{{ $thread->user->name }}</span>
                                @if($thread->is_private)
                                    <span class="cb-badge">Private mentor question</span>
                                @endif
                            </header>
                            <p>{{ $thread->body }}</p>
                            @foreach($thread->replies as $reply)
                                <div class="cb-reply">
                                    <b>{{ $reply->user->name }}</b>
                                    <p>{{ $reply->body }}</p>
                                </div>
                            @endforeach
                            @if($thread->parent_id === null)
                                <form class="discussion-reply-form" method="POST" action="{{ route('staff.courses.discussions.replies.store', [$course, $thread]) }}">
                                    @csrf
                                    <label class="field">
                                        <textarea name="body" rows="2" required maxlength="10000" placeholder="Write your instructor reply…"></textarea>
                                    </label>
                                    <button class="button button-small" type="submit">Reply as instructor</button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <div class="cb-drawer-scrim" data-cb-scrim hidden></div>

    <aside class="cb-drawer" id="module-drawer" data-cb-drawer="module-drawer" hidden aria-hidden="true">
        <div class="cb-drawer-head">
            <div>
                <p class="eyebrow">Curriculum</p>
                <h2>Add module</h2>
            </div>
            <button type="button" class="cb-drawer-close" data-cb-close aria-label="Close">×</button>
        </div>
        <form class="portal-form cb-form" method="POST" action="{{ route('staff.courses.modules.store', $course) }}">
            @csrf
            <label class="field">Module title
                <input name="title" required maxlength="180">
            </label>
            <label class="field">Introduction
                <textarea name="description" rows="3"></textarea>
            </label>
            <label class="field">Release on
                <input name="available_at" type="datetime-local">
                <small>Leave blank to make lessons available immediately.</small>
            </label>
            <button class="button" type="submit">Add module</button>
        </form>
    </aside>

    <aside class="cb-drawer" id="lesson-drawer" data-cb-drawer="lesson-drawer" hidden aria-hidden="true">
        <div class="cb-drawer-head">
            <div>
                <p class="eyebrow">Add lesson</p>
                <h2 data-cb-lesson-module-label>Module</h2>
            </div>
            <button type="button" class="cb-drawer-close" data-cb-close aria-label="Close">×</button>
        </div>
        <form class="portal-form cb-form" method="POST" action="#" data-cb-lesson-form data-cb-slug-form>
            @csrf
            <label class="field">Lesson title
                <input name="title" required maxlength="180" data-cb-slug-source>
            </label>
            <div class="cb-form-grid">
                <label class="field">URL slug
                    <input name="slug" required maxlength="180" data-cb-slug-target>
                </label>
                <label class="field">Length (minutes)
                    <input name="duration_minutes" type="number" min="1" max="600">
                </label>
            </div>
            <label class="field">Short summary
                <input name="summary" maxlength="280">
            </label>
            <label class="field">Video URL
                <input name="video_url" type="url" inputmode="url">
                <small>YouTube, Vimeo or a direct MP4/WebM link.</small>
            </label>
            <label class="field">Lesson notes
                <textarea name="content" rows="6"></textarea>
                <small>Markdown headings, lists and scripture references are supported.</small>
            </label>
            <label class="check-field"><input type="checkbox" name="is_preview" value="1"> Allow preview before enrolment</label>
            <button class="button" type="submit">Add lesson</button>
        </form>
    </aside>

    <aside class="cb-drawer" id="resource-drawer" data-cb-drawer="resource-drawer" hidden aria-hidden="true">
        <div class="cb-drawer-head">
            <div>
                <p class="eyebrow">Study resource</p>
                <h2 data-cb-resource-lesson-label>Lesson</h2>
            </div>
            <button type="button" class="cb-drawer-close" data-cb-close aria-label="Close">×</button>
        </div>
        <form class="portal-form cb-form" method="POST" enctype="multipart/form-data" action="#" data-cb-resource-form>
            @csrf
            <label class="field">Resource title
                <input name="title" required maxlength="180">
            </label>
            <label class="field">File
                <span class="file-field" data-file-field>
                    <input name="resource" type="file" required accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt" data-file-input>
                    <span class="file-field-ui" aria-hidden="true">
                        <span class="file-field-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 16V7m0 0 3.5 3.5M12 7 8.5 10.5"/><path d="M5 16.5V18a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-1.5"/></svg>
                        </span>
                        <span class="file-field-copy">
                            <strong data-file-label>Choose a file</strong>
                            <small>PDF, Word, PowerPoint, Excel or plain text</small>
                        </span>
                        <span class="file-field-action">Browse</span>
                    </span>
                </span>
            </label>
            <button class="button" type="submit">Upload resource</button>
        </form>
    </aside>
</section>
@endsection
