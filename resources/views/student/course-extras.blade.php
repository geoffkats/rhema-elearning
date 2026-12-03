@if(session('status'))<p class="portal-notice">{{ session('status') }}</p>@endif
@if($errors->any())<div class="portal-notice portal-notice-muted" role="alert">{{ $errors->first() }}</div>@endif
@if($course->sessions->isNotEmpty())
    <section class="course-extra-section" id="live-classes"><div class="section-heading"><div><p class="eyebrow">Meet and learn together</p><h2>Live classes</h2></div><span class="section-count">{{ $course->sessions->count() }} scheduled or recorded</span></div><div class="experience-grid">
        @foreach($course->sessions as $session)
            <article class="experience-card session-card"><span class="experience-kicker">{{ $session->starts_at->isFuture() ? 'UPCOMING CLASS' : 'CLASS RECORDING' }}</span><h3>{{ $session->title }}</h3><p>{{ $session->description ?: 'Join your instructor and classmates for a guided online session.' }}</p><div class="experience-meta">{{ $session->starts_at->format('D, M j · g:i A') }}@if($session->duration_minutes) · {{ $session->duration_minutes }} minutes @endif</div><a class="button button-small" href="{{ $session->starts_at->isFuture() ? $session->meeting_url : ($session->recording_url ?: $session->meeting_url) }}" target="_blank" rel="noopener noreferrer">{{ $session->starts_at->isFuture() ? 'Join live class' : 'Watch recording' }} <span aria-hidden="true">↗</span></a></article>
        @endforeach
    </div></section>
@endif

@if($course->assignments->isNotEmpty())
    <section class="course-extra-section" id="assignments"><div class="section-heading"><div><p class="eyebrow">Apply what you learn</p><h2>Assignments</h2></div><span class="section-count">{{ $course->assignments->count() }} activities</span></div><div class="experience-grid">
        @foreach($course->assignments as $assignment)
            @php($submission = $assignment->submissions->first())
            <article class="experience-card"><span class="experience-kicker">{{ str_replace('_', ' ', strtoupper($assignment->kind)) }}</span><h3>{{ $assignment->title }}</h3><p>{{ \Illuminate\Support\Str::limit($assignment->instructions, 135) }}</p><div class="experience-meta">{{ $assignment->due_at ? 'Due '.$assignment->due_at->format('M j, Y · g:i A') : 'Work at your own pace' }} · {{ number_format((float) $assignment->max_points, 0) }} points</div><a class="text-link-green" href="{{ route('student.assignments.show', [$course, $assignment]) }}">{{ $submission?->status === 'graded' ? 'View feedback' : ($submission?->status === 'submitted' ? 'View submission' : 'Open assignment') }} →</a></article>
        @endforeach
    </div></section>
@endif

@if($course->assessments->isNotEmpty())
    <section class="course-extra-section"><div class="section-heading"><div><p class="eyebrow">Check your understanding</p><h2>Quizzes and exams</h2></div><span class="section-count">{{ $course->assessments->count() }} available</span></div><div class="assessment-cards">@foreach($course->assessments as $assessment)<a class="assessment-card" href="{{ route('student.assessments.show', [$course, $assessment]) }}"><span class="assessment-card-type">{{ strtoupper($assessment->kind) }}</span><h3>{{ $assessment->title }}</h3><p>{{ $assessment->questions_count }} questions @if($assessment->duration_minutes)· {{ $assessment->duration_minutes }} min @endif</p><span class="assessment-card-link">Review instructions <b aria-hidden="true">→</b></span></a>@endforeach</div></section>
@endif

@if($course->announcements->isNotEmpty())
    <section class="course-extra-section"><div class="section-heading"><div><p class="eyebrow">From your instructors</p><h2>Course announcements</h2></div></div><div class="announcement-list">@foreach($course->announcements as $announcement)<article><p class="course-meta">{{ $announcement->published_at->format('M j, Y') }}</p><h3>{{ $announcement->title }}</h3><p>{{ $announcement->body }}</p></article>@endforeach</div></section>
@endif

<section class="course-extra-section" id="discussion-space"><div class="section-heading"><div><p class="eyebrow">Learn in community</p><h2>Discussion & mentorship</h2></div><span class="section-count">Ask, reflect and learn together</span></div>
    <div class="discussion-layout"><form class="portal-panel portal-form discussion-compose" method="POST" action="{{ route('student.discussions.store', $course) }}">@csrf<p class="eyebrow">Start a conversation</p><label class="field">Topic<input name="title" required maxlength="180" placeholder="What would you like to discuss?"></label><label class="field">Your question or reflection<textarea name="body" required rows="4" maxlength="10000" placeholder="Share a question, insight or ministry application."></textarea></label><label class="check-field"><input type="checkbox" name="is_private" value="1"> Send privately to instructors and mentors</label><button class="button button-small" type="submit">Post to course <span aria-hidden="true">→</span></button></form>
        <div class="discussion-feed">@forelse($threads as $thread)<article class="portal-panel discussion-thread"><header><span class="discussion-avatar">{{ mb_strtoupper(mb_substr($thread->user->name, 0, 1)) }}</span><div><h3>{{ $thread->title }}</h3><small>{{ $thread->user->name }} · {{ $thread->created_at->diffForHumans() }}{{ $thread->is_private ? ' · Private mentor question' : '' }}</small></div></header><p>{{ $thread->body }}</p>@foreach($thread->replies as $reply)<div class="discussion-reply"><strong>{{ $reply->user->name }} @if(in_array($reply->user->role, ['staff', 'admin'], true))<span>Instructor</span>@endif</strong><small>{{ $reply->created_at->diffForHumans() }}</small><p>{{ $reply->body }}</p></div>@endforeach<form class="discussion-reply-form" method="POST" action="{{ route('student.discussions.replies.store', [$course, $thread]) }}">@csrf<label class="field"><span class="sr-only">Reply to {{ $thread->title }}</span><textarea name="body" rows="2" required maxlength="10000" placeholder="Add a helpful reply…"></textarea></label><button class="button button-light button-small" type="submit">Reply</button></form></article>@empty<div class="portal-panel discussion-empty"><strong>Be the first to start a conversation.</strong><span>Share a question with your classmates or send a private note to your instructors.</span></div>@endforelse</div>
    </div>
</section>

@if($courseIsComplete)
    <section class="portal-panel course-complete-panel"><div><p class="eyebrow">Course completed</p><h2>Your study journey is complete.</h2><p>You completed the released lessons and course work and passed each published assessment.</p></div><a class="button" href="{{ route('student.courses.certificate', $course) }}">View certificate <span aria-hidden="true">→</span></a></section>
@endif
