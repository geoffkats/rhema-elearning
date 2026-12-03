<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\SampleLearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_enrolled_student_can_take_a_quiz_and_receive_an_auto_graded_result(): void
    {
        $teacher = User::factory()->create();
        $teacher->forceFill(['role' => User::ROLE_STAFF])->save();
        $student = User::factory()->create();
        $course = Course::factory()->create();
        Enrollment::query()->create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()]);
        $question = Question::factory()->create([
            'created_by' => $teacher->id, 'prompt' => 'Which phrase is hidden from the learner?',
            'options' => ['First distractor', 'Second choice', 'Confidential answer marker'], 'correct_answers' => [2],
        ]);
        $assessment = Assessment::factory()->create(['course_id' => $course->id, 'created_by' => $teacher->id, 'duration_minutes' => null]);
        $assessment->questions()->attach($question, ['sort_order' => 1]);

        $this->actingAs($student)->post(route('student.assessments.start', [$course, $assessment]))->assertRedirect();
        $attempt = AssessmentAttempt::query()->firstOrFail();
        $this->get(route('student.assessments.attempt', $attempt))->assertOk()->assertSee('First distractor')->assertSee('Confidential answer marker')->assertDontSee('correct_answers');

        $item = $attempt->items()->firstOrFail();
        $this->post(route('student.assessments.submit', $attempt), ['answers' => [$item->id => 2]])->assertRedirect(route('student.assessments.result', $attempt));

        $this->assertDatabaseHas('assessment_attempts', ['id' => $attempt->id, 'status' => 'graded', 'score' => 1]);
        $this->get(route('student.assessments.result', $attempt))->assertOk()->assertSee('100%');
    }

    public function test_student_cannot_start_a_course_assessment_without_an_active_enrollment(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create();
        $assessment = Assessment::factory()->create(['course_id' => $course->id]);
        $assessment->questions()->attach(Question::factory()->create());

        $this->actingAs($student)->post(route('student.assessments.start', [$course, $assessment]))->assertForbidden();
        $this->assertDatabaseCount('assessment_attempts', 0);
    }

    public function test_staff_can_build_a_question_bank_entry_but_students_cannot(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();
        $this->actingAs($staff)->post(route('staff.questions.store'), [
            'type' => 'single_choice', 'prompt' => 'Where was Jesus born?', 'options' => ['Bethlehem', 'Nazareth'],
            'correct_answers' => ['0'], 'scripture_reference' => 'Matthew 2:1', 'points' => 2,
        ])->assertRedirect();
        $this->assertDatabaseHas('questions', ['prompt' => 'Where was Jesus born?', 'type' => 'single_choice']);

        $student = User::factory()->create();
        $this->actingAs($student)->post(route('staff.questions.store'), [
            'type' => 'single_choice', 'prompt' => 'Unauthorized question', 'options' => ['A', 'B'], 'correct_answers' => ['0'], 'points' => 1,
        ])->assertForbidden();
        $this->assertDatabaseMissing('questions', ['prompt' => 'Unauthorized question']);
    }

    public function test_staff_can_edit_a_reusable_question_and_blank_choices_do_not_shift_the_answer_key(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();

        $this->actingAs($staff)->post(route('staff.questions.store'), [
            'type' => 'single_choice', 'prompt' => 'How should we read this passage?',
            'options' => ['In context', '', 'Out of context'], 'correct_answers' => ['2'], 'points' => 1,
        ])->assertRedirect();
        $question = Question::query()->firstOrFail();
        $this->assertSame(['In context', 'Out of context'], $question->options);
        $this->assertSame([1], $question->correct_answers);

        $this->get(route('staff.questions.edit', $question))->assertOk()->assertSee('Edit question');
        $this->put(route('staff.questions.update', $question), [
            'type' => 'single_choice', 'prompt' => 'Why does context matter?',
            'options' => ['Read the whole passage', 'Skip the surrounding verses'], 'correct_answers' => ['0'],
            'answer_key' => '', 'points' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('questions', ['id' => $question->id, 'prompt' => 'Why does context matter?', 'points' => 2]);
    }

    public function test_short_answers_wait_for_staff_grading_before_the_final_result_is_released(): void
    {
        $teacher = User::factory()->create();
        $teacher->forceFill(['role' => User::ROLE_STAFF])->save();
        $student = User::factory()->create();
        $course = Course::factory()->create();
        Enrollment::query()->create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()]);
        $question = Question::factory()->create([
            'created_by' => $teacher->id, 'type' => 'short_answer', 'prompt' => 'Explain one way to serve your community.',
            'options' => null, 'correct_answers' => ['manual marking expected'], 'points' => 4,
        ]);
        $assessment = Assessment::factory()->create(['course_id' => $course->id, 'created_by' => $teacher->id]);
        $assessment->questions()->attach($question, ['sort_order' => 1]);
        $this->actingAs($student)->post(route('student.assessments.start', [$course, $assessment]));
        $attempt = AssessmentAttempt::query()->firstOrFail();
        $item = $attempt->items()->firstOrFail();
        $this->post(route('student.assessments.submit', $attempt), ['answers' => [$item->id => 'I can help my neighbors.']])->assertRedirect(route('student.assessments.result', $attempt));
        $this->assertDatabaseHas('assessment_attempts', ['id' => $attempt->id, 'status' => 'pending_review']);

        $this->actingAs($teacher)->post(route('staff.grading.store', $attempt), ['grades' => [$item->id => 3], 'feedback' => [$item->id => 'Thoughtful example.']])->assertRedirect();
        $this->assertDatabaseHas('assessment_attempts', ['id' => $attempt->id, 'status' => 'graded', 'score' => 3]);
        $this->actingAs($student)->get(route('student.assessments.result', $attempt))->assertOk()->assertSee('Thoughtful example.');
    }

    public function test_staff_can_review_submitted_results_while_students_cannot_open_staff_results(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();
        $student = User::factory()->create(['name' => 'Learner Example']);
        $course = Course::factory()->create(['title' => 'Foundations of Scripture']);
        $assessment = Assessment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $staff->id,
            'title' => 'Old Testament exam',
            'kind' => 'exam',
        ]);
        AssessmentAttempt::factory()->create([
            'assessment_id' => $assessment->id,
            'user_id' => $student->id,
            'status' => 'graded',
            'score' => 18,
            'points_possible' => 20,
            'submitted_at' => now(),
            'graded_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('staff.results.index'))
            ->assertOk()
            ->assertSee('Learner Example')
            ->assertSee('Foundations of Scripture')
            ->assertSee('90%');

        $this->actingAs($student)
            ->get(route('staff.results.index'))
            ->assertForbidden();
    }

    public function test_student_receives_a_persistent_certificate_after_completing_lessons_and_passing_assessments(): void
    {
        $teacher = User::factory()->create();
        $teacher->forceFill(['role' => User::ROLE_STAFF])->save();
        $student = User::factory()->create();
        $course = Course::factory()->create();
        $enrollment = Enrollment::query()->create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now()]);
        $module = $course->modules()->create(['title' => 'Bible study', 'description' => null, 'sort_order' => 1]);
        $lesson = $module->lessons()->create(['title' => 'Read carefully', 'slug' => 'read-carefully', 'sort_order' => 1]);
        $enrollment->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);
        $question = Question::factory()->create(['created_by' => $teacher->id, 'correct_answers' => [0], 'options' => ['Context', 'Guesswork']]);
        $assessment = Assessment::factory()->create(['course_id' => $course->id, 'created_by' => $teacher->id, 'pass_percent' => 60]);
        $assessment->questions()->attach($question, ['sort_order' => 1]);

        $this->actingAs($student)->get(route('student.courses.certificate', $course))->assertForbidden();
        $this->post(route('student.assessments.start', [$course, $assessment]));
        $attempt = AssessmentAttempt::query()->firstOrFail();
        $item = $attempt->items()->firstOrFail();
        $this->post(route('student.assessments.submit', $attempt), ['answers' => [$item->id => 0]]);

        $response = $this->get(route('student.courses.certificate', $course))->assertOk()->assertSee('Certificate')->assertSee('Completion')->assertSee($student->name)->assertSee($course->title);
        $this->assertDatabaseCount('course_certificates', 1);
        $certificateNumber = $response->viewData('certificate')->certificate_number;
        $this->get(route('student.courses.certificate', $course))->assertSee($certificateNumber);
        $this->assertNotNull($enrollment->fresh()->completed_at);
    }

    public function test_sample_bible_study_content_can_be_seeded_more_than_once(): void
    {
        $this->seed(SampleLearningContentSeeder::class);
        $this->seed(SampleLearningContentSeeder::class);

        $course = Course::query()->where('slug', 'reading-the-bible-in-context')->firstOrFail();
        $this->assertDatabaseCount('courses', 1);
        $this->assertDatabaseCount('course_modules', 2);
        $this->assertDatabaseCount('lessons', 2);
        $this->assertDatabaseCount('questions', 3);
        $this->assertDatabaseCount('assessments', 1);
        $this->assertDatabaseCount('course_announcements', 1);
        $this->assertSame(3, $course->assessments()->firstOrFail()->questions()->count());
    }

    public function test_staff_can_open_the_course_builder_and_reply_to_a_student_discussion(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();
        $student = User::factory()->create(['name' => 'Amina Student']);
        $course = Course::factory()->create(['title' => 'Reading Scripture Carefully']);
        $course->discussions()->create([
            'user_id' => $student->id,
            'title' => 'How should I read the opening of John?',
            'body' => 'I want to understand the audience of this passage.',
            'is_private' => true,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.courses.edit', $course))
            ->assertOk()
            ->assertSee('Reading Scripture Carefully')
            ->assertSee('Curriculum')
            ->assertSee('How should I read the opening of John?')
            ->assertSee('Amina Student')
            ->assertSee('Private mentor question')
            ->assertSee('Reply as instructor');
    }
}
