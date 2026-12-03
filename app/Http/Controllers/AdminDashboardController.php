<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        $weekStart = now()->startOfWeek();
        $previousWeekStart = $weekStart->copy()->subWeek();
        $previousWeekEnd = $weekStart->copy()->subSecond();
        $enrollmentCount = Enrollment::query()->count();
        $completedEnrollmentCount = Enrollment::query()->where('status', 'completed')->count();

        $recentEnrollments = Enrollment::query()
            ->with(['user', 'course'])
            ->latest('enrolled_at')
            ->limit(6)
            ->get();

        $courses = Course::query()
            ->withCount(['modules', 'enrollments'])
            ->withCount(['enrollments as completed_enrollments_count' => fn ($query) => $query->where('status', 'completed')])
            ->orderByDesc('is_published')
            ->orderBy('title')
            ->limit(6)
            ->get();

        $activity = User::query()
            ->where('role', User::ROLE_STUDENT)
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (User $user): array => [
                'label' => 'Student registered',
                'detail' => $user->name.' joined the learning platform',
                'created_at' => $user->created_at,
                'kind' => 'student',
            ])
            ->concat(Course::query()->where('is_published', true)->latest('updated_at')->limit(4)->get()->map(fn (Course $course): array => [
                'label' => 'Course published',
                'detail' => $course->title.' is now in the catalogue',
                'created_at' => $course->updated_at,
                'kind' => 'course',
            ]))
            ->concat($recentEnrollments->map(fn (Enrollment $enrollment): array => [
                'label' => 'New enrollment',
                'detail' => $enrollment->user->name.' enrolled in '.$enrollment->course->title,
                'created_at' => $enrollment->enrolled_at,
                'kind' => 'enrollment',
            ]))
            ->concat(AssessmentAttempt::query()->with(['user', 'assessment'])->whereNotNull('submitted_at')->latest('submitted_at')->limit(4)->get()->map(fn (AssessmentAttempt $attempt): array => [
                'label' => 'Assessment submitted',
                'detail' => $attempt->user->name.' submitted '.$attempt->assessment->title,
                'created_at' => $attempt->submitted_at,
                'kind' => 'assessment',
            ]))
            ->sortByDesc('created_at')
            ->take(8)
            ->values();

        return view('admin.dashboard', [
            'studentCount' => User::query()->where('role', User::ROLE_STUDENT)->count(),
            'newStudentsThisWeek' => User::query()->where('role', User::ROLE_STUDENT)->where('created_at', '>=', $weekStart)->count(),
            'newStudentsLastWeek' => User::query()->where('role', User::ROLE_STUDENT)->whereBetween('created_at', [$previousWeekStart, $previousWeekEnd])->count(),
            'staffCount' => User::query()->where('role', User::ROLE_STAFF)->count(),
            'courseCount' => Course::query()->count(),
            'publishedCourseCount' => Course::query()->where('is_published', true)->count(),
            'enrollmentCount' => $enrollmentCount,
            'activeEnrollmentCount' => Enrollment::query()->where('status', 'active')->count(),
            'completionRate' => $enrollmentCount === 0 ? 0 : (int) round(($completedEnrollmentCount / $enrollmentCount) * 100),
            'recentEnrollments' => $recentEnrollments,
            'courses' => $courses,
            'activity' => $activity,
        ]);
    }
}
