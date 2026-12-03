<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Question;
use App\Services\Questions\QuestionPdfImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionBankController extends Controller
{
    public function index(Request $request): View
    {
        $questions = Question::query()
            ->with('course')
            ->withCount('assessments')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('prompt', 'like', $term)
                        ->orWhere('scripture_reference', 'like', $term);
                });
            })
            ->when($request->filled('course_id'), fn ($query) => $query->where('course_id', $request->integer('course_id')))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('staff.questions.index', [
            'questions' => $questions,
            'courses' => Course::query()->orderBy('title')->get(['id', 'title']),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'course_id' => $request->input('course_id'),
                'type' => $request->string('type')->toString(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveQuestion($request, new Question);
    }

    public function edit(Question $question): View
    {
        return view('staff.questions.edit', [
            'question' => $question,
            'courses' => Course::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        return $this->saveQuestion($request, $question);
    }

    public function destroy(Question $question): RedirectResponse
    {
        abort_if($question->assessments()->exists(), 409, 'Remove this question from its assessments before deleting it.');
        $question->delete();

        return back()->with('status', 'Question deleted.');
    }

    public function previewPdfImport(Request $request, QuestionPdfImportService $importService): JsonResponse
    {
        $validated = $request->validate([
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'count' => ['required', 'integer', Rule::in([5, 10, 15])],
            'mode' => ['required', Rule::in(['generate', 'extract'])],
        ]);

        $questions = $importService->preview(
            $validated['pdf'],
            (int) $validated['count'],
            $validated['mode'],
        );

        return response()->json([
            'course_id' => $validated['course_id'] ?? null,
            'questions' => $questions,
        ]);
    }

    public function storePdfImport(Request $request, QuestionPdfImportService $importService): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'questions' => ['required', 'array', 'min:1', 'max:30'],
            'questions.*.selected' => ['nullable', 'boolean'],
            'questions.*.type' => ['required', Rule::in(['single_choice', 'multiple_choice', 'true_false', 'short_answer'])],
            'questions.*.prompt' => ['required', 'string', 'max:8000'],
            'questions.*.options' => ['nullable', 'array', 'max:8'],
            'questions.*.options.*' => ['nullable', 'string', 'max:300'],
            'questions.*.correct_answers' => ['nullable', 'array', 'max:8'],
            'questions.*.explanation' => ['nullable', 'string', 'max:5000'],
            'questions.*.scripture_reference' => ['nullable', 'string', 'max:160'],
            'questions.*.points' => ['nullable', 'numeric', 'min:0.25', 'max:100'],
            'questions.*.answer_key' => ['nullable', 'string', 'max:1000'],
        ]);

        $selected = collect($validated['questions'])
            ->filter(fn (array $question): bool => (bool) ($question['selected'] ?? false) && filled($question['prompt'] ?? null))
            ->values()
            ->all();

        $created = $importService->import(
            $request->user(),
            $selected,
            isset($validated['course_id']) ? (int) $validated['course_id'] : null,
        );

        return redirect()
            ->route('staff.questions.index')
            ->with('status', count($created).' '.str('question')->plural(count($created)).' imported into the question bank.');
    }

    private function saveQuestion(Request $request, Question $question): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'type' => ['required', Rule::in(['single_choice', 'multiple_choice', 'true_false', 'short_answer'])],
            'prompt' => ['required', 'string', 'max:8000'],
            'options' => ['nullable', 'array', 'max:8'],
            'options.*' => ['nullable', 'string', 'max:300'],
            'correct_answers' => ['nullable', 'array', 'max:8'],
            'correct_answers.*' => ['integer', 'min:0', 'max:7'],
            'correct_answer' => ['nullable', 'integer', 'min:0', 'max:7'],
            'answer_key' => ['nullable', 'string', 'max:1000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'scripture_reference' => ['nullable', 'string', 'max:160'],
            'bible_translation' => ['nullable', 'string', 'max:40'],
            'scripture_passage' => ['nullable', 'string', 'max:10000'],
            'points' => ['required', 'numeric', 'min:0.25', 'max:100'],
        ]);

        $selectedIndexes = collect($validated['correct_answers'] ?? [])
            ->when(
                array_key_exists('correct_answer', $validated) && $validated['correct_answer'] !== null,
                fn ($collection) => $collection->push((int) $validated['correct_answer'])
            )
            ->map(fn (string|int $answer): int => (int) $answer)
            ->unique()
            ->values();

        $options = [];
        $answers = [];
        foreach ($validated['options'] ?? [] as $index => $option) {
            $option = trim((string) $option);
            if ($option === '') {
                continue;
            }
            if ($selectedIndexes->contains((int) $index)) {
                $answers[] = count($options);
            }
            $options[] = $option;
        }

        $objective = $validated['type'] !== 'short_answer';
        abort_if($objective && count($options) < 2, 422, 'Add at least two answer choices.');
        abort_if($objective && ($answers === [] || collect($answers)->contains(fn (int $answer): bool => ! array_key_exists($answer, $options))), 422, 'Choose a valid correct answer.');
        abort_if(in_array($validated['type'], ['single_choice', 'true_false'], true) && count($answers) !== 1, 422, 'This question type requires exactly one correct answer.');
        abort_if($validated['type'] === 'true_false' && (count($options) !== 2 || $options !== ['True', 'False']), 422, 'True/false questions must use the True and False choices.');

        $attributes = [
            'course_id' => $validated['course_id'] ?? null,
            'type' => $validated['type'],
            'prompt' => $validated['prompt'],
            'options' => $objective ? $options : null,
            'correct_answers' => $objective ? $answers : [trim((string) ($validated['answer_key'] ?? ''))],
            'explanation' => filled($validated['explanation'] ?? null) ? $validated['explanation'] : null,
            'scripture_reference' => filled($validated['scripture_reference'] ?? null) ? $validated['scripture_reference'] : null,
            'bible_translation' => filled($validated['bible_translation'] ?? null) ? $validated['bible_translation'] : null,
            'scripture_passage' => filled($validated['scripture_passage'] ?? null) ? $validated['scripture_passage'] : null,
            'points' => $validated['points'],
            'is_published' => true,
        ];

        if (! $question->exists) {
            $attributes['created_by'] = $request->user()->id;
        }

        $question->fill($attributes)->save();

        return redirect()
            ->route('staff.questions.index')
            ->with('status', $question->wasRecentlyCreated ? 'Question saved to the question bank.' : 'Question updated.');
    }
}
