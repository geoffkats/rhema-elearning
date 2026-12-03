<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\CourseDiscussion;
use App\Models\LessonResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseEngagementController extends Controller
{
    public function assignment(Request $request, Course $course, CourseAssignment $assignment): View
    {
        abort_unless($assignment->course_id === $course->id && $assignment->is_published, 404);
        $this->ensureEnrolled($request, $course);
        $submission = $assignment->submissions()->whereBelongsTo($request->user())->first();

        return view('student.assignments.show', compact('course', 'assignment', 'submission'));
    }

    public function submitAssignment(Request $request, Course $course, CourseAssignment $assignment): RedirectResponse
    {
        abort_unless($assignment->course_id === $course->id && $assignment->is_published, 404);
        $this->ensureEnrolled($request, $course);
        $validated = $request->validate([
            'body' => ['nullable', 'required_without:file', 'string', 'max:20000'],
            'file' => ['nullable', 'required_without:body', 'file', 'mimes:pdf,doc,docx,txt', 'extensions:pdf,doc,docx,txt', 'max:20480'],
        ]);
        abort_unless(trim((string) ($validated['body'] ?? '')) !== '' || $request->hasFile('file'), 422, 'Add your written response or attach a document before submitting.');

        $submission = $assignment->submissions()->firstOrNew(['user_id' => $request->user()->id]);
        abort_if($submission->status === 'graded', 409, 'This assignment has already been graded.');
        $attributes = [
            'body' => trim((string) ($validated['body'] ?? '')) ?: null,
            'submitted_at' => now(),
            'status' => 'submitted',
            'score' => null,
            'feedback' => null,
            'graded_at' => null,
        ];
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store('assignment-submissions', 'local');
            abort_unless($filePath, 500, 'The uploaded document could not be saved. Please try again.');
            if ($submission->file_path) {
                Storage::disk('local')->delete($submission->file_path);
            }
            $attributes['file_path'] = $filePath;
            $attributes['original_name'] = $file->getClientOriginalName();
        }
        $submission->fill($attributes)->save();

        return redirect()->route('student.assignments.show', [$course, $assignment])->with('status', 'Your assignment has been submitted.');
    }

    public function downloadSubmission(Request $request, Course $course, CourseAssignment $assignment): StreamedResponse
    {
        $this->ensureEnrolled($request, $course);
        abort_unless($assignment->course_id === $course->id, 404);
        $submission = $assignment->submissions()->whereBelongsTo($request->user())->firstOrFail();
        abort_unless($submission->file_path, 404);

        return Storage::disk('local')->download($submission->file_path, $submission->original_name);
    }

    public function startDiscussion(Request $request, Course $course): RedirectResponse
    {
        $this->ensureEnrolled($request, $course);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'is_private' => ['nullable', 'boolean'],
        ]);
        $course->discussions()->create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'is_private' => $request->boolean('is_private'),
        ]);

        return back()->with('status', 'Your discussion was posted.');
    }

    public function reply(Request $request, Course $course, CourseDiscussion $discussion): RedirectResponse
    {
        $this->ensureEnrolled($request, $course);
        abort_unless($discussion->course_id === $course->id && $discussion->parent_id === null, 404);
        abort_unless(! $discussion->is_private || $discussion->user_id === $request->user()->id || in_array($request->user()->role, ['staff', 'admin'], true), 404);
        $validated = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $course->discussions()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $discussion->id,
            'body' => $validated['body'],
        ]);

        return back()->with('status', 'Your reply was added.');
    }

    public function downloadResource(Request $request, Course $course, LessonResource $resource): StreamedResponse
    {
        $resource->load('lesson.module');
        abort_unless($resource->lesson->module->course_id === $course->id, 404);
        abort_if($resource->lesson->module->available_at?->isFuture(), 404);
        abort_unless($request->user()->enrollments()->whereBelongsTo($course)->where('status', 'active')->exists() || $resource->lesson->is_preview, 403);

        return Storage::disk('local')->download($resource->file_path, $resource->original_name);
    }

    private function ensureEnrolled(Request $request, Course $course): void
    {
        abort_unless($request->user()->enrollments()->whereBelongsTo($course)->where('status', 'active')->exists(), 403);
    }
}
