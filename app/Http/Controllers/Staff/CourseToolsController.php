<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\CourseDiscussion;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseToolsController extends Controller
{
    public function storeResource(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->module()->where('course_id', $course->id)->exists(), 404);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'resource' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt', 'extensions:pdf,doc,docx,ppt,pptx,xls,xlsx,txt', 'max:20480'],
        ]);
        $file = $request->file('resource');
        $filePath = $file->store('lesson-resources', 'local');
        abort_unless($filePath, 500, 'The uploaded resource could not be saved. Please try again.');
        $lesson->resources()->create([
            'uploaded_by' => $request->user()->id,
            'title' => $validated['title'],
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize(),
        ]);

        return back()->with('status', 'Study resource added to the lesson.');
    }

    public function storeSession(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'meeting_url' => ['required', 'url:http,https', 'max:2048'],
            'recording_url' => ['nullable', 'url:http,https', 'max:2048'],
            'starts_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
        ]);
        $course->sessions()->create($validated + ['created_by' => $request->user()->id]);

        return back()->with('status', 'Live class added to the course schedule.');
    }

    public function storeAssignment(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'kind' => ['required', 'in:essay,reflection,ministry_application,reading_response'],
            'instructions' => ['required', 'string', 'max:20000'],
            'due_at' => ['nullable', 'date'],
            'max_points' => ['required', 'numeric', 'min:1', 'max:10000'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $validated['is_published'] = $request->boolean('is_published');
        $course->assignments()->create($validated + ['created_by' => $request->user()->id]);

        return back()->with('status', 'Assignment added to the course.');
    }

    public function reviewAssignment(CourseAssignment $assignment): View
    {
        return view('staff.assignments.review', [
            'assignment' => $assignment->load('course'),
            'submissions' => $assignment->submissions()->with('user')->where('status', 'submitted')->latest('submitted_at')->paginate(20),
            'submissionCount' => $assignment->submissions()->where('status', 'submitted')->count(),
        ]);
    }

    public function reviewQueue(): View
    {
        $assignments = CourseAssignment::query()
            ->with('course')
            ->whereHas('submissions', fn ($query) => $query->where('status', 'submitted'))
            ->withCount(['submissions as pending_submissions_count' => fn ($query) => $query->where('status', 'submitted')])
            ->latest()
            ->paginate(20);

        return view('staff.assignments.index', compact('assignments'));
    }

    public function gradeSubmission(Request $request, CourseAssignment $assignment, AssignmentSubmission $submission): RedirectResponse
    {
        abort_unless($submission->course_assignment_id === $assignment->id && $submission->status === 'submitted', 404);
        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:'.$assignment->max_points],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);
        $submission->update([
            'score' => $validated['score'],
            'feedback' => $validated['feedback'] ?? null,
            'status' => 'graded',
            'graded_at' => now(),
        ]);

        return back()->with('status', 'Assignment feedback saved.');
    }

    public function replyToDiscussion(Request $request, Course $course, CourseDiscussion $discussion): RedirectResponse
    {
        abort_unless($discussion->course_id === $course->id && $discussion->parent_id === null, 404);
        $validated = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $course->discussions()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $discussion->id,
            'body' => $validated['body'],
        ]);

        return back()->with('status', 'Instructor reply posted.');
    }

    public function downloadSubmission(CourseAssignment $assignment, AssignmentSubmission $submission): StreamedResponse
    {
        abort_unless($submission->course_assignment_id === $assignment->id && $submission->file_path, 404);

        return Storage::disk('local')->download($submission->file_path, $submission->original_name);
    }
}
