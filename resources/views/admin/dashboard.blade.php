@extends('layouts.portal')
@section('title', 'Administration — Rhema Bible College')
@section('workspace-title', 'Dashboard')
@section('content')
<section class="portal-page admin-dashboard">
    <header class="portal-heading admin-heading">
        <div><p class="eyebrow">College operations · {{ now()->format('l, j F Y') }}</p><h1>Administrator dashboard</h1><p>A live overview of learners, course delivery and platform activity.</p></div>
        <a class="button" href="{{ route('admin.staff.create') }}">＋ Add staff login</a>
    </header>

    <div class="portal-metrics admin-metrics">
        <a class="admin-metric" href="#recent-enrollments"><span>Students</span><strong>{{ number_format($studentCount) }}</strong><small>{{ $newStudentsThisWeek }} joined this week <b>{{ $newStudentsLastWeek > 0 ? ($newStudentsThisWeek >= $newStudentsLastWeek ? '↑' : '↓') : '•' }} vs last week</b></small></a>
        <a class="admin-metric" href="{{ route('admin.staff.index') }}"><span>Staff accounts</span><strong>{{ number_format($staffCount) }}</strong><small>Manage staff access <b>View accounts →</b></small></a>
        <a class="admin-metric" href="{{ route('courses.index') }}"><span>Published courses</span><strong>{{ number_format($publishedCourseCount) }}</strong><small>{{ number_format($courseCount - $publishedCourseCount) }} drafts · {{ number_format($courseCount) }} total <b>Open catalogue →</b></small></a>
        <a class="admin-metric" href="#recent-enrollments"><span>Active enrollments</span><strong>{{ number_format($activeEnrollmentCount) }}</strong><small>{{ number_format($enrollmentCount) }} total enrollments <b>{{ $completionRate }}% completed</b></small></a>
    </div>

    <div class="admin-dashboard-grid">
        <section class="portal-panel admin-panel" id="recent-enrollments">
            <div class="portal-panel-heading"><div><p class="eyebrow">Learner pipeline</p><h2>Recent enrollments</h2><p>Latest course registrations and their current status.</p></div><span class="portal-count">{{ $enrollmentCount }} total</span></div>
            @forelse($recentEnrollments as $enrollment)
                <article class="admin-enrollment-row" id="enrollment-{{ $enrollment->id }}">
                    <span class="admin-avatar">{{ mb_strtoupper(mb_substr($enrollment->user->name, 0, 1)) }}</span>
                    <div class="admin-enrollment-person"><strong>{{ $enrollment->user->name }}</strong><small>{{ $enrollment->user->email }}</small></div>
                    <div class="admin-enrollment-course"><strong>{{ $enrollment->course->title }}</strong><small>Enrolled {{ $enrollment->enrolled_at->diffForHumans() }}</small></div>
                    <span class="portal-status {{ $enrollment->status === 'active' ? 'is-published' : '' }}">{{ ucfirst($enrollment->status) }}</span>
                </article>
            @empty
                <div class="admin-table-empty"><strong>No enrollments yet</strong><span>Student course registrations will appear here.</span></div>
            @endforelse
        </section>

        <aside class="portal-panel admin-panel admin-activity-panel">
            <div class="portal-panel-heading"><div><p class="eyebrow">Live feed</p><h2>Recent activity</h2><p>Latest events across the learning platform.</p></div></div>
            @forelse($activity as $event)
                <article class="admin-activity-item"><span class="admin-activity-dot is-{{ $event['kind'] }}"></span><div><strong>{{ $event['label'] }}</strong><p>{{ $event['detail'] }}</p><small>{{ $event['created_at']?->diffForHumans() }}</small></div></article>
            @empty
                <div class="admin-table-empty"><strong>Nothing to report yet</strong><span>New learner and course activity will show here.</span></div>
            @endforelse
        </aside>

        <section class="portal-panel admin-panel admin-course-panel">
            <div class="portal-panel-heading"><div><p class="eyebrow">Teaching overview</p><h2>Course performance</h2><p>Enrollment and completion at a glance.</p></div><a class="text-link-green" href="{{ route('staff.dashboard') }}">Open course builder →</a></div>
            @forelse($courses as $course)
                <article class="admin-course-row">
                    <div class="admin-course-title"><strong>{{ $course->title }}</strong><span class="portal-status {{ $course->is_published ? 'is-published' : '' }}">{{ $course->is_published ? 'Published' : 'Draft' }}</span></div>
                    <div class="admin-course-stats"><span>{{ $course->enrollments_count }} learners</span><span>{{ $course->modules_count }} modules</span><span>{{ $course->completed_enrollments_count }} completed</span></div>
                    <div class="admin-progress-track" role="progressbar" aria-label="{{ $course->title }} completion rate" aria-valuenow="{{ $course->enrollments_count > 0 ? (int) round($course->completed_enrollments_count / $course->enrollments_count * 100) : 0 }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $course->enrollments_count > 0 ? min(100, (int) round($course->completed_enrollments_count / $course->enrollments_count * 100)) : 0 }}%"></span></div>
                    <a href="{{ route('staff.courses.edit', $course) }}">Manage course →</a>
                </article>
            @empty
                <div class="admin-table-empty"><strong>No courses have been created</strong><span>Build a course and it will appear in this overview.</span><a class="button" href="{{ route('staff.courses.create') }}">Create course</a></div>
            @endforelse
        </section>
    </div>
</section>
@endsection
