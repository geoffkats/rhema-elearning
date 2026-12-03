<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LearningManagementController extends Controller
{
    public function createCourse(): View
    {
        return view('staff.courses.create');
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'slug' => ['required', 'alpha_dash', 'max:180', 'unique:courses,slug'],
            'summary' => ['required', 'string', 'max:280'], 'description' => ['nullable', 'string', 'max:20000'],
            'level' => ['required', 'string', 'max:60'], 'duration_label' => ['nullable', 'string', 'max:80'], 'is_published' => ['nullable', 'boolean'],
        ]);
        $validated['is_published'] = $request->boolean('is_published');
        $course = Course::query()->create($validated);

        return redirect()->route('staff.courses.edit', $course)->with('status', 'Course created. Add modules and lessons to build the learning path.');
    }

    public function editCourse(Course $course): View
    {
        return view('staff.courses.edit', ['course' => $course->load([
            'modules.lessons.resources',
            'assessments',
            'announcements',
            'sessions',
            'assignments' => fn ($query) => $query->withCount(['submissions as pending_submissions_count' => fn ($submissions) => $submissions->where('status', 'submitted')]),
            'discussions' => fn ($query) => $query->whereNull('parent_id')->with(['user', 'replies']),
        ])]);
    }

    public function updateCourse(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'slug' => ['required', 'alpha_dash', 'max:180', Rule::unique('courses', 'slug')->ignore($course->id)],
            'summary' => ['required', 'string', 'max:280'], 'description' => ['nullable', 'string', 'max:20000'],
            'level' => ['required', 'string', 'max:60'], 'duration_label' => ['nullable', 'string', 'max:80'], 'is_published' => ['nullable', 'boolean'],
        ]);
        $validated['is_published'] = $request->boolean('is_published');
        $course->update($validated);

        return back()->with('status', 'Course details saved.');
    }

    public function storeModule(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'available_at' => ['nullable', 'date'],
        ]);
        $course->modules()->create($validated + ['sort_order' => ((int) $course->modules()->max('sort_order')) + 1]);

        return back()->with('status', 'Course module added.');
    }

    public function storeLesson(Request $request, Course $course, CourseModule $module): RedirectResponse
    {
        abort_unless($module->course_id === $course->id, 404);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'slug' => ['required', 'alpha_dash', 'max:180', Rule::unique('lessons', 'slug')->where('course_module_id', $module->id)],
            'summary' => ['nullable', 'string', 'max:280'], 'content' => ['nullable', 'string', 'max:50000'],
            'video_url' => ['nullable', 'url:http,https', 'max:2048'], 'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'], 'is_preview' => ['nullable', 'boolean'],
        ]);
        $validated['is_preview'] = $request->boolean('is_preview');
        $validated['sort_order'] = ((int) $module->lessons()->max('sort_order')) + 1;
        $module->lessons()->create($validated);

        return back()->with('status', 'Lesson added to the module.');
    }

    public function assessments(): View
    {
        return view('staff.assessments.index', [
            'assessments' => Assessment::query()->with('course')->withCount(['questions', 'attempts'])->latest()->paginate(20),
            'courses' => Course::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function createAssessment(): View
    {
        return view('staff.assessments.create', [
            'assessment' => new Assessment,
            'courses' => Course::query()->orderBy('title')->get(['id', 'title']),
            'questions' => Question::query()->where('is_published', true)->with('course')->orderByDesc('created_at')->get(),
        ]);
    }

    public function storeAssessment(Request $request): RedirectResponse
    {
        $assessment = DB::transaction(function () use ($request): Assessment {
            $validated = $this->validatedAssessment($request);
            $assessment = Assessment::query()->create($validated + ['created_by' => $request->user()->id]);
            $assessment->questions()->sync($this->questionSelection($validated['question_ids']));

            return $assessment;
        });

        return redirect()->route('staff.assessments.edit', $assessment)->with('status', 'Assessment saved.');
    }

    public function editAssessment(Assessment $assessment): View
    {
        return view('staff.assessments.edit', [
            'assessment' => $assessment->load('questions'), 'courses' => Course::query()->orderBy('title')->get(['id', 'title']),
            'questions' => Question::query()->where('is_published', true)->where(fn ($query) => $query->whereNull('course_id')->orWhere('course_id', $assessment->course_id))->orderByDesc('created_at')->get(),
        ]);
    }

    public function updateAssessment(Request $request, Assessment $assessment): RedirectResponse
    {
        DB::transaction(function () use ($request, $assessment): void {
            $validated = $this->validatedAssessment($request);
            $assessment->update(collect($validated)->except('question_ids')->all());
            $assessment->questions()->sync($this->questionSelection($validated['question_ids']));
        });

        return back()->with('status', 'Assessment updated.');
    }

    public function gradingQueue(): View
    {
        $attempts = AssessmentAttempt::query()->with(['user', 'assessment.course'])->where('status', 'pending_review')->latest('submitted_at')->paginate(20);

        return view('staff.assessments.grading', compact('attempts'));
    }

    public function results(): View
    {
        $attempts = AssessmentAttempt::query()
            ->with(['user', 'assessment.course'])
            ->whereIn('status', ['graded', 'pending_review'])
            ->latest('submitted_at')
            ->paginate(30);

        return view('staff.results.index', compact('attempts'));
    }

    public function gradeAttempt(Request $request, AssessmentAttempt $attempt): RedirectResponse
    {
        abort_unless($attempt->status === 'pending_review', 409);
        $items = $attempt->items()->where('type', 'short_answer')->whereNotNull('answer')->get();
        $rules = [];
        foreach ($items as $item) {
            $rules["grades.{$item->id}"] = ['required', 'numeric', 'min:0', 'max:'.$item->points];
            $rules["feedback.{$item->id}"] = ['nullable', 'string', 'max:2000'];
        }
        $validated = $request->validate($rules);
        DB::transaction(function () use ($attempt, $items, $validated): void {
            foreach ($items as $item) {
                $item->update(['awarded_points' => $validated['grades'][$item->id], 'feedback' => $validated['feedback'][$item->id] ?? null]);
            }
            $attempt->update(['score' => $attempt->items()->sum('awarded_points'), 'status' => 'graded', 'graded_at' => now()]);
        });

        return back()->with('status', 'Written responses graded.');
    }

    public function storeAnnouncement(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate(['title' => ['required', 'string', 'max:180'], 'body' => ['required', 'string', 'max:10000'], 'publish_now' => ['nullable', 'boolean']]);
        $course->announcements()->create([
            'created_by' => $request->user()->id, 'title' => $validated['title'], 'body' => $validated['body'],
            'published_at' => $request->boolean('publish_now') ? now() : null,
        ]);

        return back()->with('status', 'Course announcement saved.');
    }

    /** @return array<string, mixed> */
    private function validatedAssessment(Request $request): array
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'], 'kind' => ['required', Rule::in(['quiz', 'exam'])],
            'title' => ['required', 'string', 'max:180'], 'instructions' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:480'], 'pass_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'attempts_allowed' => ['required', 'integer', 'min:1', 'max:10'], 'question_ids' => ['required', 'array', 'min:1', 'max:100'],
            'question_ids.*' => ['required', 'integer', 'distinct', 'exists:questions,id'], 'randomize_questions' => ['nullable', 'boolean'],
            'show_feedback' => ['nullable', 'boolean'], 'is_published' => ['nullable', 'boolean'], 'opens_at' => ['nullable', 'date'], 'closes_at' => ['nullable', 'date', 'after:opens_at'],
        ]);
        $selectedQuestionCount = Question::query()->whereIn('id', $validated['question_ids'])->where('is_published', true)
            ->where(fn ($query) => $query->whereNull('course_id')->orWhere('course_id', $validated['course_id']))->count();
        abort_unless($selectedQuestionCount === count($validated['question_ids']), 422, 'Choose published questions from the question bank or this course.');
        foreach (['randomize_questions', 'show_feedback', 'is_published'] as $booleanField) {
            $validated[$booleanField] = $request->boolean($booleanField);
        }
        $validated['opens_at'] = $validated['opens_at'] ?? null;
        $validated['closes_at'] = $validated['closes_at'] ?? null;

        return $validated;
    }

    /** @param array<int, int|string> $questionIds
     * @return array<int, array{sort_order: int}>
     */
    private function questionSelection(array $questionIds): array
    {
        return collect($questionIds)->mapWithKeys(fn (int|string $id, int $index): array => [(int) $id => ['sort_order' => $index + 1]])->all();
    }
}
