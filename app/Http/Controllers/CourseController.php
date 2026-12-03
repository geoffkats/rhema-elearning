<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\CourseCompletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $courses = Course::query()->where('is_published', true)->withCount('modules')->orderBy('sort_order')->get();

        return view('courses.index', compact('courses'));
    }

    public function show(Course $course): View
    {
        abort_unless($course->is_published, 404);

        return view('courses.show', ['course' => $course->load([
            'modules' => fn ($query) => $query->where(fn ($modules) => $modules->whereNull('available_at')->orWhere('available_at', '<=', now()))->with('lessons'),
        ])]);
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);

        $enrollment = $request->user()->enrollments()->firstOrCreate(
            ['course_id' => $course->id],
            ['status' => 'active', 'enrolled_at' => now()],
        );

        return redirect()->route('student.courses.show', $enrollment->course);
    }

    public function enrolled(Request $request, Course $course, CourseCompletionService $completion): View
    {
        $enrollment = $request->user()->enrollments()->whereBelongsTo($course)->firstOrFail();
        $upcomingModules = $course->modules()
            ->whereNotNull('available_at')
            ->where('available_at', '>', now())
            ->orderBy('available_at')
            ->get(['id', 'title', 'description', 'available_at']);
        $course->load([
            'modules' => fn ($query) => $query->where(fn ($modules) => $modules->whereNull('available_at')->orWhere('available_at', '<=', now()))->with('lessons.resources'),
            'assessments' => fn ($query) => $query->where('is_published', true)->withCount('questions'),
            'announcements' => fn ($query) => $query->whereNotNull('published_at')->latest('published_at'),
            'sessions' => fn ($query) => $query->where(fn ($sessions) => $sessions->where('starts_at', '>=', now())->orWhereNotNull('recording_url')),
            'assignments' => fn ($query) => $query->where('is_published', true)->with(['submissions' => fn ($submissions) => $submissions->whereBelongsTo($request->user())]),
        ]);
        $threads = $course->discussions()
            ->whereNull('parent_id')
            ->where(fn ($query) => $query->where('is_private', false)->orWhere('user_id', $request->user()->id))
            ->with(['user', 'replies'])
            ->latest()
            ->limit(20)
            ->get();
        $completedLessonIds = $enrollment->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id')->all();
        $courseIsComplete = $completion->isComplete($enrollment);
        if ($courseIsComplete && ! $enrollment->completed_at) {
            $enrollment->forceFill(['completed_at' => now()])->save();
        }

        return view('student.courses.show', compact('course', 'enrollment', 'completedLessonIds', 'courseIsComplete', 'threads', 'upcomingModules'));
    }
}
