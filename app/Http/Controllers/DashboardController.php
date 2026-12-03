<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\CourseSession;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $enrollments = $user->enrollments()
            ->with([
                'course.modules' => fn ($query) => $query->where(fn ($modules) => $modules->whereNull('available_at')->orWhere('available_at', '<=', now()))->with('lessons'),
                'course.assignments' => fn ($query) => $query->where('is_published', true)->with(['submissions' => fn ($submissions) => $submissions->where('user_id', $user->id)]),
                'course.sessions' => fn ($query) => $query->where('starts_at', '>=', now()),
                'course.assessments' => fn ($query) => $query->where('is_published', true)->with(['attempts' => fn ($attempts) => $attempts->where('user_id', $user->id)]),
                'course.announcements' => fn ($query) => $query->whereNotNull('published_at')->where('published_at', '<=', now()),
                'lessonProgress' => fn ($query) => $query->whereNotNull('completed_at')->with('lesson'),
                'certificate',
            ])
            ->latest('enrolled_at')
            ->get();

        $enrollments->each(function (Enrollment $enrollment): void {
            $lessonIds = $enrollment->course->modules->flatMap->lessons->pluck('id');
            $lessonCount = $lessonIds->count();
            $completedCount = $enrollment->lessonProgress->whereIn('lesson_id', $lessonIds)->count();
            $enrollment->setAttribute('lesson_count', $lessonCount);
            $enrollment->setAttribute('completed_lesson_count', $completedCount);
            $enrollment->setAttribute('progress_percent', $lessonCount > 0 ? min(100, (int) round(($completedCount / $lessonCount) * 100)) : 0);
            $enrollment->setAttribute('assignment_count', $enrollment->course->assignments->count());
            $enrollment->setAttribute('graded_assignment_count', $enrollment->course->assignments->filter(fn (CourseAssignment $assignment): bool => $assignment->submissions->first()?->status === 'graded')->count());
        });

        $assignments = $enrollments
            ->flatMap(fn (Enrollment $enrollment): Collection => $enrollment->course->assignments
                ->filter(fn (CourseAssignment $assignment): bool => $assignment->submissions->first()?->status !== 'graded')
                ->each(function (CourseAssignment $assignment) use ($enrollment): void {
                    $assignment->setRelation('course', $enrollment->course);
                    $assignment->setAttribute('student_status', $assignment->submissions->first()?->status === 'submitted' ? 'Awaiting feedback' : 'To submit');
                }))
            ->sortBy(fn (CourseAssignment $assignment): int => $assignment->due_at?->getTimestamp() ?? PHP_INT_MAX)
            ->values();

        $assessments = $enrollments
            ->flatMap(fn (Enrollment $enrollment): Collection => $enrollment->course->assessments
                ->filter(fn (Assessment $assessment): bool => $this->assessmentIsOpen($assessment))
                ->each(function (Assessment $assessment) use ($enrollment): void {
                    $assessment->setRelation('course', $enrollment->course);
                    $inProgress = $assessment->attempts->firstWhere('status', 'in_progress');
                    $assessment->setAttribute('student_status', $inProgress instanceof AssessmentAttempt ? 'In progress' : 'Open');
                    $assessment->setAttribute('student_url', $inProgress instanceof AssessmentAttempt
                        ? route('student.assessments.attempt', $inProgress)
                        : route('student.assessments.show', [$enrollment->course, $assessment]));
                }))
            ->sortBy(fn (Assessment $assessment): int => $assessment->closes_at?->getTimestamp() ?? PHP_INT_MAX)
            ->values();

        $sessions = $enrollments
            ->flatMap(fn (Enrollment $enrollment): Collection => $enrollment->course->sessions->each(fn (CourseSession $session) => $session->setRelation('course', $enrollment->course)))
            ->sortBy(fn (CourseSession $session): int => $session->starts_at->getTimestamp())
            ->take(4)
            ->values();

        $lessonCount = (int) $enrollments->sum('lesson_count');
        $completedLessonCount = (int) $enrollments->sum('completed_lesson_count');

        $availableCourses = Course::query()
            ->where('is_published', true)
            ->whereDoesntHave('enrollments', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('student.dashboard', [
            'enrollments' => $enrollments,
            'availableCourses' => $availableCourses,
            'assignments' => $assignments->take(5),
            'assessments' => $assessments->take(5),
            'sessions' => $sessions,
            'activity' => $this->learningActivity($enrollments),
            'courseCount' => $enrollments->count(),
            'activeCourseCount' => $enrollments->where('status', 'active')->count(),
            'completedCourseCount' => $enrollments->where('status', 'completed')->count(),
            'lessonCount' => $lessonCount,
            'completedLessonCount' => $completedLessonCount,
            'progressPercent' => $lessonCount > 0 ? min(100, (int) round(($completedLessonCount / $lessonCount) * 100)) : 0,
            'toSubmitCount' => $assignments->where('student_status', 'To submit')->count(),
            'awaitingCount' => $assignments->where('student_status', 'Awaiting feedback')->count(),
            'gradedCount' => (int) $enrollments->sum('graded_assignment_count'),
            'openAssessmentCount' => $assessments->count(),
            'certificateCount' => $enrollments->filter(fn (Enrollment $enrollment): bool => $enrollment->certificate !== null)->count(),
            'certificates' => $enrollments->filter(fn (Enrollment $enrollment): bool => $enrollment->certificate !== null)->values(),
            'hasTasks' => $assignments->isNotEmpty() || $assessments->isNotEmpty() || $sessions->isNotEmpty(),
        ]);
    }

    private function assessmentIsOpen(Assessment $assessment): bool
    {
        if ($assessment->opens_at?->isFuture() || $assessment->closes_at?->isPast()) {
            return false;
        }

        if ($assessment->attempts->contains(fn (AssessmentAttempt $attempt): bool => $this->attemptPassed($assessment, $attempt))) {
            return false;
        }

        $finishedAttempts = $assessment->attempts->whereIn('status', ['graded', 'pending_review'])->count();

        return $assessment->attempts->contains('status', 'in_progress') || $finishedAttempts < $assessment->attempts_allowed;
    }

    private function attemptPassed(Assessment $assessment, AssessmentAttempt $attempt): bool
    {
        return $attempt->status === 'graded'
            && (float) $attempt->points_possible > 0
            && (((float) $attempt->score / (float) $attempt->points_possible) * 100) >= $assessment->pass_percent;
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     * @return Collection<int, array{label: string, detail: string, created_at: Carbon|null, kind: string}>
     */
    private function learningActivity(Collection $enrollments): Collection
    {
        $events = collect();

        foreach ($enrollments as $enrollment) {
            $events->push([
                'label' => 'Enrolled in a course',
                'detail' => 'You joined '.$enrollment->course->title,
                'created_at' => $enrollment->enrolled_at,
                'kind' => 'enrollment',
            ]);

            if ($enrollment->certificate !== null) {
                $events->push([
                    'label' => 'Certificate issued',
                    'detail' => $enrollment->course->title.' · '.$enrollment->certificate->certificate_number,
                    'created_at' => $enrollment->certificate->issued_at,
                    'kind' => 'course',
                ]);
            }

            foreach ($enrollment->lessonProgress as $progress) {
                $events->push([
                    'label' => 'Lesson completed',
                    'detail' => ($progress->lesson->title ?? 'A lesson').' · '.$enrollment->course->title,
                    'created_at' => $progress->completed_at,
                    'kind' => 'course',
                ]);
            }

            foreach ($enrollment->course->assignments as $assignment) {
                $submission = $assignment->submissions->first();
                if ($submission?->graded_at !== null) {
                    $events->push([
                        'label' => 'Assignment graded',
                        'detail' => $assignment->title.' · '.$enrollment->course->title,
                        'created_at' => $submission->graded_at,
                        'kind' => 'assessment',
                    ]);
                } elseif ($submission?->submitted_at !== null) {
                    $events->push([
                        'label' => 'Assignment submitted',
                        'detail' => $assignment->title.' · '.$enrollment->course->title,
                        'created_at' => $submission->submitted_at,
                        'kind' => 'assessment',
                    ]);
                }
            }

            foreach ($enrollment->course->assessments as $assessment) {
                foreach ($assessment->attempts as $attempt) {
                    if ($attempt->submitted_at === null) {
                        continue;
                    }

                    $events->push([
                        'label' => $attempt->status === 'graded' ? 'Quiz graded' : 'Quiz submitted',
                        'detail' => $assessment->title.' · '.$enrollment->course->title,
                        'created_at' => $attempt->submitted_at,
                        'kind' => 'assessment',
                    ]);
                }
            }

            foreach ($enrollment->course->announcements as $announcement) {
                $events->push([
                    'label' => 'Course announcement',
                    'detail' => $announcement->title.' · '.$enrollment->course->title,
                    'created_at' => $announcement->published_at,
                    'kind' => 'course',
                ]);
            }
        }

        return $events
            ->sortByDesc(fn (array $event): int => $event['created_at']?->getTimestamp() ?? 0)
            ->take(8)
            ->values();
    }
}
