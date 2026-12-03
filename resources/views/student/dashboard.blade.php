@extends('layouts.portal')
@section('title', 'My learning — Rhema Bible College')
@section('workspace-title', 'Dashboard')
@section('content')
<section class="portal-page admin-dashboard">
    <header class="portal-heading admin-heading">
        <div>
            <p class="eyebrow">Student learning · {{ now()->format('l, j F Y') }}</p>
            <h1>Student dashboard</h1>
            <p>Welcome, {{ auth()->user()->name }}. Your courses, assignments, quizzes and progress in one place.</p>
        </div>
        <div class="builder-actions">
            <a class="button button-light" href="{{ route('student.assessments.history') }}">Assessment history</a>
            <a class="button" href="{{ route('courses.index') }}">Explore courses <span aria-hidden="true">→</span></a>
        </div>
    </header>

    @if($toSubmitCount > 0)
        <a class="assignment-inbox-notice" href="#student-tasks">
            <span>
                <strong>{{ $toSubmitCount }} assignment{{ $toSubmitCount === 1 ? '' : 's' }} still to submit</strong>
                <small>{{ $awaitingCount > 0 ? $awaitingCount.' already sent and waiting for feedback.' : 'Open the list and send your work.' }}</small>
            </span>
            <b>Review assignments →</b>
        </a>
    @elseif($openAssessmentCount > 0)
        <a class="assignment-inbox-notice" href="#student-tasks">
            <span>
                <strong>{{ $openAssessmentCount }} {{ $openAssessmentCount === 1 ? 'quiz' : 'quizzes' }} ready for you</strong>
                <small>Start or continue an open assessment.</small>
            </span>
            <b>Open quizzes →</b>
        </a>
    @endif

    <div class="portal-metrics admin-metrics">
        <a class="admin-metric" href="#my-courses">
            <span>My courses</span>
            <strong>{{ number_format($courseCount) }}</strong>
            <small>{{ $activeCourseCount }} active · {{ $completedCourseCount }} completed <b>View studies →</b></small>
        </a>
        <a class="admin-metric" href="#my-courses">
            <span>Lesson progress</span>
            <strong>{{ $progressPercent }}%</strong>
            <small>{{ $completedLessonCount }} of {{ $lessonCount }} lessons <b>Keep going →</b></small>
        </a>
        <a class="admin-metric" href="#student-tasks">
            <span>Assignments</span>
            <strong>{{ number_format($toSubmitCount) }}</strong>
            <small>{{ $awaitingCount }} awaiting feedback <b>{{ $gradedCount }} graded</b></small>
        </a>
        <a class="admin-metric" href="#student-certificates">
            <span>Quizzes & certificates</span>
            <strong>{{ number_format($openAssessmentCount) }}</strong>
            <small>Open quizzes <b>{{ $certificateCount }} certificate{{ $certificateCount === 1 ? '' : 's' }}</b></small>
        </a>
    </div>

    <div class="admin-dashboard-grid">
        <section class="portal-panel admin-panel" id="student-tasks">
            <div class="portal-panel-heading">
                <div>
                    <p class="eyebrow">This week</p>
                    <h2>Up next</h2>
                    <p>Live classes, assignments and quizzes that need you.</p>
                </div>
            </div>
            @if($hasTasks)
                @if($sessions->isNotEmpty())
                    <div class="student-task-group">
                        <p class="eyebrow">Live classes</p>
                        @foreach($sessions as $session)
                            <article class="admin-course-row">
                                <div class="admin-course-title"><strong>{{ $session->title }}</strong><span class="portal-status is-published">Live</span></div>
                                <div class="admin-course-stats"><span>{{ $session->course->title }}</span><span>{{ $session->starts_at->format('D, j M, g:i A') }}</span></div>
                                <a href="{{ route('student.courses.show', $session->course) }}">Open course →</a>
                            </article>
                        @endforeach
                    </div>
                @endif
                @if($assignments->isNotEmpty())
                    <div class="student-task-group">
                        <p class="eyebrow">Assignments</p>
                        @foreach($assignments as $assignment)
                            <article class="admin-course-row">
                                <div class="admin-course-title"><strong>{{ $assignment->title }}</strong><span class="portal-status {{ $assignment->student_status === 'Awaiting feedback' ? 'is-published' : '' }}">{{ $assignment->student_status }}</span></div>
                                <div class="admin-course-stats"><span>{{ $assignment->course->title }}</span><span>{{ $assignment->due_at ? 'Due '.$assignment->due_at->format('D, j M, g:i A') : 'No due date' }}</span></div>
                                <a href="{{ route('student.assignments.show', [$assignment->course, $assignment]) }}">Open assignment →</a>
                            </article>
                        @endforeach
                    </div>
                @endif
                @if($assessments->isNotEmpty())
                    <div class="student-task-group">
                        <p class="eyebrow">Quizzes and exams</p>
                        @foreach($assessments as $assessment)
                            <article class="admin-course-row">
                                <div class="admin-course-title"><strong>{{ $assessment->title }}</strong><span class="portal-status is-published">{{ $assessment->student_status }}</span></div>
                                <div class="admin-course-stats"><span>{{ $assessment->course->title }}</span><span>{{ $assessment->closes_at ? 'Closes '.$assessment->closes_at->format('D, j M, g:i A') : 'Open now' }}</span></div>
                                <a href="{{ $assessment->student_url }}">{{ $assessment->student_status === 'In progress' ? 'Continue quiz →' : 'Start quiz →' }}</a>
                            </article>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="admin-table-empty"><strong>Nothing is due right now</strong><span>New classes, assignments and quizzes will show up here.</span></div>
            @endif
        </section>

        <aside class="portal-panel admin-panel admin-activity-panel">
            <div class="portal-panel-heading">
                <div>
                    <p class="eyebrow">Live feed</p>
                    <h2>Recent activity</h2>
                    <p>Lessons, grades, announcements and certificates.</p>
                </div>
            </div>
            @forelse($activity as $event)
                <article class="admin-activity-item">
                    <span class="admin-activity-dot is-{{ $event['kind'] }}"></span>
                    <div>
                        <strong>{{ $event['label'] }}</strong>
                        <p>{{ $event['detail'] }}</p>
                        <small>{{ $event['created_at']?->diffForHumans() }}</small>
                    </div>
                </article>
            @empty
                <div class="admin-table-empty"><strong>Nothing to report yet</strong><span>Your learning activity will show here.</span></div>
            @endforelse
        </aside>

        <section class="portal-panel admin-panel admin-course-panel" id="my-courses">
            <div class="portal-panel-heading">
                <div>
                    <p class="eyebrow">Your studies</p>
                    <h2>My courses</h2>
                    <p>Lesson progress for every course you are enrolled in.</p>
                </div>
                <span class="portal-count">{{ $enrollments->count() }} {{ \Illuminate\Support\Str::plural('course', $enrollments->count()) }}</span>
            </div>
            @forelse($enrollments as $enrollment)
                <article class="admin-course-row">
                    <div class="admin-course-title">
                        <strong>{{ $enrollment->course->title }}</strong>
                        <span class="portal-status {{ $enrollment->status === 'completed' ? 'is-published' : '' }}">{{ ucfirst($enrollment->status) }}</span>
                    </div>
                    <div class="admin-course-stats">
                        <span>{{ $enrollment->course->level }}</span>
                        <span>{{ $enrollment->completed_lesson_count }} of {{ $enrollment->lesson_count }} lessons</span>
                        <span>{{ $enrollment->graded_assignment_count }} / {{ $enrollment->assignment_count }} assignments graded</span>
                    </div>
                    <div class="admin-progress-track" role="progressbar" aria-label="{{ $enrollment->course->title }} lesson progress" aria-valuenow="{{ $enrollment->progress_percent }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $enrollment->progress_percent }}%"></span></div>
                    <a href="{{ route('student.courses.show', $enrollment->course) }}">Continue →</a>
                </article>
            @empty
                <div class="admin-table-empty">
                    <strong>No courses yet</strong>
                    <span>When you enrol, your lessons, assignments and progress will appear here.</span>
                    <a class="button" href="{{ route('courses.index') }}">Explore courses</a>
                </div>
            @endforelse
        </section>

        <section class="portal-panel admin-panel student-dashboard-span" id="student-certificates">
            <div class="portal-panel-heading">
                <div>
                    <p class="eyebrow">Completed study</p>
                    <h2>Certificates</h2>
                    <p>Awards issued when a course is complete.</p>
                </div>
                <span class="portal-count">{{ $certificateCount }}</span>
            </div>
            @forelse($certificates as $enrollment)
                <article class="admin-course-row">
                    <div class="admin-course-title"><strong>{{ $enrollment->course->title }}</strong><span class="portal-status is-published">Issued</span></div>
                    <div class="admin-course-stats"><span>{{ $enrollment->certificate->certificate_number }}</span><span>{{ $enrollment->certificate->issued_at?->format('j M Y') }}</span></div>
                    <a href="{{ route('student.courses.certificate', $enrollment->course) }}">View certificate →</a>
                </article>
            @empty
                <div class="admin-table-empty"><strong>No certificates yet</strong><span>Finish a course’s lessons, assignments and quizzes to earn one.</span></div>
            @endforelse
        </section>

        @if($availableCourses->isNotEmpty())
            <section class="portal-panel admin-panel student-dashboard-span" id="explore-courses">
                <div class="portal-panel-heading">
                    <div>
                        <p class="eyebrow">Keep growing</p>
                        <h2>More to explore</h2>
                        <p>Published courses you have not joined yet.</p>
                    </div>
                    <a class="text-link-green" href="{{ route('courses.index') }}">Full catalogue →</a>
                </div>
                @foreach($availableCourses as $course)
                    <article class="admin-course-row">
                        <div class="admin-course-title"><strong>{{ $course->title }}</strong><span class="portal-status is-published">{{ $course->level }}</span></div>
                        <div class="admin-course-stats"><span>{{ $course->summary }}</span></div>
                        <a href="{{ route('courses.show', $course) }}">View course →</a>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
</section>
@endsection
