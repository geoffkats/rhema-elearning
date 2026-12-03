<?php

namespace App\Services\Questions;

use App\Models\Question;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class QuestionPdfImportService
{
    public function __construct(
        private PdfTextExtractor $pdfTextExtractor,
        private LlmQuestionGenerator $llmQuestionGenerator,
    ) {}

    /**
     * @return list<array{
     *     type: string,
     *     prompt: string,
     *     options: list<string>|null,
     *     correct_answers: list<int|string>,
     *     explanation: string|null,
     *     scripture_reference: string|null,
     *     points: float|int
     * }>
     */
    public function preview(UploadedFile $pdf, int $count, string $mode): array
    {
        if (! in_array($mode, ['generate', 'extract'], true)) {
            throw ValidationException::withMessages(['mode' => 'Choose a valid import mode.']);
        }

        if (! in_array($count, [5, 10, 15], true)) {
            throw ValidationException::withMessages(['count' => 'Choose 5, 10, or 15 questions.']);
        }

        try {
            $text = $this->pdfTextExtractor->extract($pdf->getRealPath() ?: $pdf->getPathname());
            $questions = $this->llmQuestionGenerator->generate($text, $count, $mode);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['pdf' => $exception->getMessage()]);
        }

        if ($questions === []) {
            throw ValidationException::withMessages(['pdf' => 'No usable questions were generated from this PDF.']);
        }

        return $questions;
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @return list<Question>
     */
    public function import(User $user, array $questions, ?int $courseId): array
    {
        if ($questions === []) {
            throw ValidationException::withMessages(['questions' => 'Select at least one question to import.']);
        }

        return DB::transaction(function () use ($user, $questions, $courseId): array {
            $created = [];

            foreach ($questions as $index => $payload) {
                $normalized = $this->normalizeForPersistence($payload, $index);
                $created[] = Question::query()->create([
                    ...$normalized,
                    'course_id' => $courseId,
                    'created_by' => $user->id,
                    'is_published' => true,
                ]);
            }

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     type: string,
     *     prompt: string,
     *     options: list<string>|null,
     *     correct_answers: list<int|string>,
     *     explanation: string|null,
     *     scripture_reference: string|null,
     *     points: float|int
     * }
     */
    private function normalizeForPersistence(array $payload, int $index): array
    {
        $type = (string) ($payload['type'] ?? '');
        $prompt = trim((string) ($payload['prompt'] ?? ''));
        $prefix = "questions.{$index}";

        if ($prompt === '') {
            throw ValidationException::withMessages(["{$prefix}.prompt" => 'Each imported question needs a prompt.']);
        }

        if (! in_array($type, ['single_choice', 'multiple_choice', 'true_false', 'short_answer'], true)) {
            throw ValidationException::withMessages(["{$prefix}.type" => 'Each imported question needs a valid type.']);
        }

        $points = max(0.25, min(100, (float) ($payload['points'] ?? 1)));
        $explanation = filled($payload['explanation'] ?? null) ? (string) $payload['explanation'] : null;
        $scripture = filled($payload['scripture_reference'] ?? null) ? (string) $payload['scripture_reference'] : null;

        if ($type === 'short_answer') {
            $answer = is_array($payload['correct_answers'] ?? null)
                ? trim((string) ($payload['correct_answers'][0] ?? ''))
                : trim((string) ($payload['answer_key'] ?? ''));

            return [
                'type' => $type,
                'prompt' => $prompt,
                'options' => null,
                'correct_answers' => [$answer],
                'explanation' => $explanation,
                'scripture_reference' => $scripture,
                'points' => $points,
            ];
        }

        $options = [];
        foreach ((array) ($payload['options'] ?? []) as $option) {
            $option = trim((string) $option);
            if ($option !== '') {
                $options[] = $option;
            }
        }

        if ($type === 'true_false') {
            $options = ['True', 'False'];
        }

        if (count($options) < 2) {
            throw ValidationException::withMessages(["{$prefix}.options" => 'Choice questions need at least two options.']);
        }

        $answers = [];
        foreach ((array) ($payload['correct_answers'] ?? []) as $answer) {
            if (is_numeric($answer) && array_key_exists((int) $answer, $options)) {
                $answers[] = (int) $answer;
            }
        }
        $answers = array_values(array_unique($answers));

        if ($answers === []) {
            throw ValidationException::withMessages(["{$prefix}.correct_answers" => 'Mark at least one correct answer.']);
        }

        if (in_array($type, ['single_choice', 'true_false'], true) && count($answers) !== 1) {
            throw ValidationException::withMessages(["{$prefix}.correct_answers" => 'This question type needs exactly one correct answer.']);
        }

        return [
            'type' => $type,
            'prompt' => $prompt,
            'options' => $options,
            'correct_answers' => $answers,
            'explanation' => $explanation,
            'scripture_reference' => $scripture,
            'points' => $points,
        ];
    }
}
