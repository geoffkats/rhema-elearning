<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\Question;
use Illuminate\Database\Seeder;

class SampleLearningContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $course = Course::query()->firstOrCreate(['slug' => 'reading-the-bible-in-context'], [
            'title' => 'Reading the Bible in Context',
            'summary' => 'Build a thoughtful, grounded approach to reading Scripture with attention to its context and message.',
            'description' => 'A sample learning path for the Rhema Bible College online campus. Explore literary context, audience, genre and faithful application.',
            'level' => 'Certificate', 'duration_label' => '4 weeks', 'is_published' => true, 'sort_order' => 1,
        ]);
        $context = $course->modules()->firstOrCreate(['title' => 'Start with the context'], [
            'description' => 'Discover how context helps readers follow the message of a passage.', 'sort_order' => 1,
        ]);
        $reading = $course->modules()->firstOrCreate(['title' => 'Read with understanding'], [
            'description' => 'Notice genre, audience and the shape of a biblical book.', 'sort_order' => 2,
        ]);
        $context->lessons()->firstOrCreate(['slug' => 'why-context-matters'], [
            'title' => 'Why context matters', 'summary' => 'Read each passage as part of a larger message.',
            'content' => "## Begin with the passage\n\nBefore applying a verse, read the paragraphs around it. Notice who is speaking, who is listening, and what question or situation the passage addresses.\n\n### A simple reading practice\n\n1. Read the whole section slowly.\n2. Note repeated words and important transitions.\n3. Ask what the first audience would have heard.\n4. Reflect on a faithful application for today.\n\nKeep a study journal as you work through the course.",
            'duration_minutes' => 18, 'sort_order' => 1, 'is_preview' => true,
        ]);
        $reading->lessons()->firstOrCreate(['slug' => 'genre-audience-and-purpose'], [
            'title' => 'Genre, audience and purpose', 'summary' => 'Recognize how different biblical writings communicate.',
            'content' => "## Read according to the kind of writing\n\nNarrative, poetry, prophecy, letters and wisdom literature use language in different ways. Ask what kind of writing you are reading and how its original audience might have understood it.\n\nLook for the author's purpose and the place of the passage within the wider book.",
            'duration_minutes' => 22, 'sort_order' => 1, 'is_preview' => false,
        ]);
        $questions = [
            Question::query()->firstOrCreate(['prompt' => 'What is a helpful first step when studying a Bible verse?'], [
                'type' => 'single_choice', 'options' => ['Read only the verse aloud', 'Read the surrounding passage', 'Begin with a modern application', 'Ignore the book it comes from'],
                'correct_answers' => [1], 'explanation' => 'Reading the surrounding passage helps reveal the author’s point and the flow of thought.',
                'scripture_reference' => '2 Timothy 3:16–17', 'points' => 1, 'is_published' => true,
            ]),
            Question::query()->firstOrCreate(['prompt' => 'Every biblical book uses the same style of writing.'], [
                'type' => 'true_false', 'options' => ['True', 'False'], 'correct_answers' => [1],
                'explanation' => 'Scripture includes different forms of writing, including narrative, poetry, prophecy, letters and wisdom.',
                'points' => 1, 'is_published' => true,
            ]),
            Question::query()->firstOrCreate(['prompt' => 'Name one question you can ask to understand the context of a passage.'], [
                'type' => 'short_answer', 'options' => null, 'correct_answers' => [''],
                'explanation' => 'Consider the speaker, audience, setting, purpose and surrounding passage.',
                'points' => 2, 'is_published' => true,
            ]),
        ];
        $assessment = Assessment::query()->firstOrCreate(['course_id' => $course->id, 'title' => 'Context and interpretation check'], [
            'kind' => 'quiz', 'instructions' => 'Read each question carefully. Your written response will be reviewed by a member of the teaching team.',
            'duration_minutes' => 15, 'pass_percent' => 60, 'attempts_allowed' => 2, 'randomize_questions' => false,
            'show_feedback' => true, 'is_published' => true,
        ]);
        $assessment->questions()->sync(collect($questions)->mapWithKeys(fn (Question $question, int $index): array => [$question->id => ['sort_order' => $index + 1]])->all());
        $course->announcements()->firstOrCreate(['title' => 'Welcome to the online classroom'], [
            'body' => 'Begin with the first lesson and keep a study journal for your observations and questions.', 'published_at' => now(),
        ]);
    }
}
