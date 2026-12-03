<?php

namespace App\Services\Questions;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class LlmQuestionGenerator
{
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
    public function generate(string $sourceText, int $count, string $mode): array
    {
        $apiKey = (string) config('services.llm.key');
        $baseUrl = rtrim((string) config('services.llm.base_url', 'https://api.openai.com/v1'), '/');
        $model = (string) config('services.llm.model', 'gpt-4o-mini');

        if ($apiKey === '') {
            throw new RuntimeException('Configure LLM_API_KEY in your environment to import questions from a PDF.');
        }

        $trimmed = Str::limit($sourceText, 18000, '…');
        $system = $mode === 'extract'
            ? 'You extract existing quiz or exam questions from study notes. Return only JSON.'
            : 'You write new Bible-college assessment questions grounded in the supplied study notes. Return only JSON.';

        $user = <<<PROMPT
Create exactly {$count} assessment questions from these notes.

Mode: {$mode}
Allowed types: single_choice, multiple_choice, true_false, short_answer
Rules:
- single_choice / true_false: exactly one correct answer index
- multiple_choice: one or more correct answer indexes
- true_false options must be exactly ["True","False"]
- short_answer: options null, correct_answers is an array with one expected answer string (may be empty)
- Keep prompts clear and suitable for Rhema Bible College learners
- Include scripture_reference when the notes support it, otherwise null
- Default points to 1

Return JSON:
{"questions":[{"type":"single_choice","prompt":"...","options":["A","B"],"correct_answers":[0],"explanation":null,"scripture_reference":null,"points":1}]}

NOTES:
{$trimmed}
PROMPT;

        try {
            $response = Http::baseUrl($baseUrl)
                ->withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->connectTimeout(10)
                ->timeout(90)
                ->post('/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The question generator could not reach the LLM service.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('The LLM service returned an error while generating questions.');
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('The LLM service returned an empty response.');
        }

        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('The LLM service returned invalid JSON.');
        }

        $questions = $decoded['questions'] ?? $decoded;

        if (! is_array($questions)) {
            throw new RuntimeException('The LLM response did not include a questions list.');
        }

        return array_values(array_filter(array_map(
            fn (mixed $question): ?array => $this->normalizeQuestion($question),
            $questions
        )));
    }

    /**
     * @return array{
     *     type: string,
     *     prompt: string,
     *     options: list<string>|null,
     *     correct_answers: list<int|string>,
     *     explanation: string|null,
     *     scripture_reference: string|null,
     *     points: float|int
     * }|null
     */
    private function normalizeQuestion(mixed $question): ?array
    {
        if (! is_array($question)) {
            return null;
        }

        $type = (string) ($question['type'] ?? '');
        $prompt = trim((string) ($question['prompt'] ?? ''));

        if ($prompt === '' || ! in_array($type, ['single_choice', 'multiple_choice', 'true_false', 'short_answer'], true)) {
            return null;
        }

        $options = null;
        $correctAnswers = [];

        if ($type === 'short_answer') {
            $key = trim((string) (is_array($question['correct_answers'] ?? null)
                ? ($question['correct_answers'][0] ?? '')
                : ($question['answer_key'] ?? '')));
            $correctAnswers = [$key];
        } else {
            $rawOptions = is_array($question['options'] ?? null) ? $question['options'] : [];
            $options = [];
            foreach ($rawOptions as $option) {
                $option = trim((string) $option);
                if ($option !== '') {
                    $options[] = $option;
                }
            }

            if ($type === 'true_false') {
                $options = ['True', 'False'];
            }

            $rawAnswers = is_array($question['correct_answers'] ?? null) ? $question['correct_answers'] : [];
            foreach ($rawAnswers as $answer) {
                if (is_numeric($answer)) {
                    $index = (int) $answer;
                    if (array_key_exists($index, $options)) {
                        $correctAnswers[] = $index;
                    }
                }
            }

            $correctAnswers = array_values(array_unique($correctAnswers));

            if ($options === [] || $correctAnswers === []) {
                return null;
            }

            if (in_array($type, ['single_choice', 'true_false'], true)) {
                $correctAnswers = [(int) $correctAnswers[0]];
            }
        }

        return [
            'type' => $type,
            'prompt' => Str::limit($prompt, 8000, ''),
            'options' => $options,
            'correct_answers' => $correctAnswers,
            'explanation' => filled($question['explanation'] ?? null) ? Str::limit((string) $question['explanation'], 5000, '') : null,
            'scripture_reference' => filled($question['scripture_reference'] ?? null) ? Str::limit((string) $question['scripture_reference'], 160, '') : null,
            'points' => max(0.25, min(100, (float) ($question['points'] ?? 1))),
        ];
    }
}
