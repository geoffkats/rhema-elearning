<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use App\Services\Questions\PdfTextExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_view_the_question_library_with_filters(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();
        $course = Course::factory()->create(['title' => 'Gospels Survey']);
        Question::factory()->create([
            'created_by' => $staff->id,
            'course_id' => $course->id,
            'prompt' => 'Who wrote the fourth Gospel?',
            'type' => 'single_choice',
            'scripture_reference' => 'John 1:1',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.questions.index', ['q' => 'fourth Gospel', 'course_id' => $course->id, 'type' => 'single_choice']))
            ->assertOk()
            ->assertSee('Question library')
            ->assertSee('Who wrote the fourth Gospel?')
            ->assertSee('Import from PDF')
            ->assertSee('Used in 0 assessments')
            ->assertSee('John 1:1');
    }

    public function test_staff_can_save_a_true_false_question_from_the_library_form(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();

        $this->actingAs($staff)->post(route('staff.questions.store'), [
            'type' => 'true_false',
            'prompt' => 'Jesus rose from the dead.',
            'options' => ['True', 'False'],
            'correct_answer' => 0,
            'points' => 1,
        ])->assertRedirect(route('staff.questions.index'));

        $this->assertDatabaseHas('questions', [
            'prompt' => 'Jesus rose from the dead.',
            'type' => 'true_false',
        ]);
        $question = Question::query()->firstOrFail();
        $this->assertSame(['True', 'False'], $question->options);
        $this->assertSame([0], $question->correct_answers);
    }

    public function test_staff_can_save_optional_bible_and_grading_details(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();

        $this->actingAs($staff)->post(route('staff.questions.store'), [
            'type' => 'short_answer',
            'prompt' => 'How should believers handle Scripture?',
            'answer_key' => 'With reverence and careful study',
            'scripture_reference' => '2 Timothy 3:16–17',
            'bible_translation' => 'ESV',
            'scripture_passage' => 'All Scripture is breathed out by God...',
            'explanation' => 'Scripture equips us for every good work.',
            'points' => 1,
        ])->assertRedirect(route('staff.questions.index'));

        $this->assertDatabaseHas('questions', [
            'prompt' => 'How should believers handle Scripture?',
            'bible_translation' => 'ESV',
            'scripture_reference' => '2 Timothy 3:16–17',
        ]);
        $question = Question::query()->firstOrFail();
        $this->assertSame('All Scripture is breathed out by God...', $question->scripture_passage);
        $this->assertSame(['With reverence and careful study'], $question->correct_answers);
    }

    public function test_staff_can_preview_and_import_questions_from_a_pdf(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();
        $course = Course::factory()->create();
        config([
            'services.llm.key' => 'test-key',
            'services.llm.base_url' => 'https://llm.test/v1',
            'services.llm.model' => 'gpt-test',
        ]);

        Http::fake([
            'https://llm.test/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'questions' => [[
                                'type' => 'single_choice',
                                'prompt' => 'What is the central message of the Gospel?',
                                'options' => ['Grace', 'Wealth', 'Status'],
                                'correct_answers' => [0],
                                'explanation' => null,
                                'scripture_reference' => 'Ephesians 2:8',
                                'points' => 1,
                            ]],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $pdf = UploadedFile::fake()->createWithContent('notes.pdf', $this->samplePdf('Grace is the gift of God.'));

        $preview = $this->actingAs($staff)->postJson(route('staff.questions.import.preview'), [
            'pdf' => $pdf,
            'course_id' => $course->id,
            'count' => 5,
            'mode' => 'generate',
        ]);

        $preview->assertOk()->assertJsonPath('questions.0.prompt', 'What is the central message of the Gospel?');

        $this->actingAs($staff)->post(route('staff.questions.import.store'), [
            'course_id' => $course->id,
            'questions' => [[
                'selected' => 1,
                'type' => 'single_choice',
                'prompt' => 'What is the central message of the Gospel?',
                'options' => ['Grace', 'Wealth', 'Status'],
                'correct_answers' => [0],
                'scripture_reference' => 'Ephesians 2:8',
                'points' => 1,
            ]],
        ])->assertRedirect(route('staff.questions.index'));

        $this->assertDatabaseHas('questions', [
            'prompt' => 'What is the central message of the Gospel?',
            'course_id' => $course->id,
            'created_by' => $staff->id,
        ]);
    }

    public function test_pdf_text_extractor_reads_plain_text_streams(): void
    {
        $path = storage_path('framework/testing-notes.pdf');
        file_put_contents($path, $this->samplePdf('Context shapes faithful Bible reading.'));

        $text = app(PdfTextExtractor::class)->extract($path);

        $this->assertStringContainsString('Context shapes faithful Bible reading.', $text);
        @unlink($path);
    }

    private function samplePdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 100 700 Td ({$escaped}) Tj ET";
        $length = strlen($stream);

        return "%PDF-1.4\n".
            "1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n".
            "2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n".
            "3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources<< /Font<< /F1 5 0 R >> >> >>endobj\n".
            "4 0 obj<< /Length {$length} >>stream\n{$stream}\nendstream\nendobj\n".
            "5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\n".
            "xref\n0 6\n0000000000 65535 f \ntrailer<< /Size 6 /Root 1 0 R >>\nstartxref\n0\n%%EOF";
    }
}
