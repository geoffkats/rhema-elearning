<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function show(Request $request, Course $course, Assessment $assessment): View
    {
        abort_unless($assessment->course_id === $course->id, 404);
        $this->ensureEnrollment($request, $course);
        abort_unless($assessment->is_published, 404);
        $attempts = $assessment->attempts()->whereBelongsTo($request->user())->latest('attempt_number')->get();
        $openAttempt = $attempts->firstWhere('status', 'in_progress');
        $isAvailable = (! $assessment->opens_at || $assessment->opens_at->isPast()) && (! $assessment->closes_at || $assessment->closes_at->isFuture());

        return view('student.assessments.show', [
            'course' => $course,
            'assessment' => $assessment->loadCount('questions'),
            'attempts' => $attempts,
            'openAttempt' => $openAttempt,
            'isAvailable' => $isAvailable,
            'canStart' => $isAvailable && $assessment->questions_count > 0 && ($openAttempt || $attempts->count() < $assessment->attempts_allowed),
        ]);
    }

    public function start(Request $request, Course $course, Assessment $assessment): RedirectResponse
    {
        $this->ensureEnrollment($request, $course);
        abort_unless($assessment->course_id === $course->id && $assessment->is_published, 404);
        abort_if($assessment->opens_at?->isFuture() || $assessment->closes_at?->isPast(), 403, 'This assessment is outside its available time window.');

        $attempt = DB::transaction(function () use ($request, $assessment): AssessmentAttempt {
            $existing = $assessment->attempts()->whereBelongsTo($request->user())->where('status', 'in_progress')->first();
            if ($existing) {
                return $existing;
            }
            $attemptNumber = (int) $assessment->attempts()->whereBelongsTo($request->user())->max('attempt_number') + 1;
            abort_if($attemptNumber > $assessment->attempts_allowed, 403, 'You have used all allowed attempts.');
            $questions = $assessment->questions;
            abort_if($questions->isEmpty(), 409, 'This assessment does not have any questions yet.');
            if ($assessment->randomize_questions) {
                $questions = $questions->shuffle()->values();
            }
            $attempt = $assessment->attempts()->create([
                'user_id' => $request->user()->id,
                'attempt_number' => $attemptNumber,
                'status' => 'in_progress',
                'started_at' => now(),
                'points_possible' => $questions->sum(fn ($question): float => (float) ($question->pivot->points ?? $question->points)),
            ]);
            foreach ($questions as $index => $question) {
                $attempt->items()->create([
                    'question_id' => $question->id,
                    'prompt' => $question->prompt,
                    'type' => $question->type,
                    'explanation' => $question->explanation,
                    'scripture_reference' => $question->scripture_reference,
                    'options' => $question->options,
                    'correct_answers' => $question->correct_answers,
                    'points' => $question->pivot->points ?? $question->points,
                    'sort_order' => $index + 1,
                ]);
            }

            return $attempt;
        });

        return redirect()->route('student.assessments.attempt', $attempt);
    }

    public function attempt(Request $request, AssessmentAttempt $attempt): View|RedirectResponse
    {
        $this->ensureOwnership($request, $attempt);
        if ($attempt->status !== 'in_progress') {
            return redirect()->route('student.assessments.result', $attempt);
        }
        $attempt->load(['assessment.course', 'items']);
        $deadline = $attempt->assessment->duration_minutes ? $attempt->started_at->copy()->addMinutes($attempt->assessment->duration_minutes) : null;

        return view('student.assessments.attempt', compact('attempt', 'deadline'));
    }

    public function submit(Request $request, AssessmentAttempt $attempt): RedirectResponse
    {
        $this->ensureOwnership($request, $attempt);
        abort_unless($attempt->status === 'in_progress', 409);
        $attempt->load('items');
        $rules = ['answers' => ['nullable', 'array']];
        foreach ($attempt->items as $item) {
            if ($item->type === 'multiple_choice') {
                $rules["answers.{$item->id}"] = ['nullable', 'array'];
                $rules["answers.{$item->id}.*"] = ['integer', 'between:0,'.(count($item->options ?? []) - 1)];
            } elseif ($item->type === 'short_answer') {
                $rules["answers.{$item->id}"] = ['nullable', 'string', 'max:4000'];
            } else {
                $rules["answers.{$item->id}"] = ['nullable', 'integer', 'between:0,'.(count($item->options ?? []) - 1)];
            }
        }
        $validated = $request->validate($rules);

        DB::transaction(function () use ($attempt, $validated): void {
            $score = 0.0;
            $needsReview = false;
            foreach ($attempt->items as $item) {
                $response = $validated['answers'][$item->id] ?? null;
                $updates = [];
                if ($item->type === 'short_answer') {
                    $updates['answer'] = trim((string) $response);
                    $expected = trim((string) ($item->correct_answers[0] ?? ''));
                    if ($expected !== '' && Str::lower(trim((string) $response)) === Str::lower($expected)) {
                        $updates['awarded_points'] = $item->points;
                    } elseif (trim((string) $response) === '') {
                        $updates['awarded_points'] = 0;
                    } else {
                        $needsReview = true;
                    }
                } else {
                    $selected = is_array($response) ? array_values(array_unique(array_map('intval', $response))) : ($response === null || $response === '' ? [] : [(int) $response]);
                    sort($selected);
                    $correct = array_map('intval', $item->correct_answers ?? []);
                    sort($correct);
                    $updates['selected_options'] = $selected;
                    $updates['awarded_points'] = $selected === $correct ? $item->points : 0;
                }
                $item->update($updates);
                $score += (float) ($updates['awarded_points'] ?? 0);
            }
            $attempt->update([
                'score' => $score,
                'status' => $needsReview ? 'pending_review' : 'graded',
                'submitted_at' => now(),
                'graded_at' => $needsReview ? null : now(),
            ]);
        });

        return redirect()->route('student.assessments.result', $attempt);
    }

    public function result(Request $request, AssessmentAttempt $attempt): View
    {
        $this->ensureOwnership($request, $attempt);
        abort_unless($attempt->status !== 'in_progress', 404);
        $attempt->load(['assessment.course', 'items']);
        $percentage = $attempt->points_possible > 0 ? round(((float) $attempt->score / (float) $attempt->points_possible) * 100) : 0;

        return view('student.assessments.result', compact('attempt', 'percentage'));
    }

    public function history(Request $request): View
    {
        $attempts = $request->user()->assessmentAttempts()->with(['assessment.course'])->where('status', '!=', 'in_progress')->latest('submitted_at')->paginate(20);

        return view('student.assessments.history', compact('attempts'));
    }

    private function ensureEnrollment(Request $request, Course $course): void
    {
        abort_unless($request->user()->enrollments()->whereBelongsTo($course)->where('status', 'active')->exists(), 403);
    }

    private function ensureOwnership(Request $request, AssessmentAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
    }
}
