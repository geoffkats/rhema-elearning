<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\CourseAssignment;
use App\Models\CourseCertificate;
use App\Models\CourseModule;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('student.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_summarizes_the_students_progress_tasks_and_activity(): void
    {
        $student = User::factory()->create(['name' => 'Amina Learner']);
        $teacher = User::factory()->create();
        $course = Course::factory()->create([
            'title' => 'Romans Study',
            'slug' => 'romans-study',
            'level' => 'Certificate',
        ]);
        $enrollment = Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now()->subDays(3),
        ]);
        $module = CourseModule::query()->create([
            'course_id' => $course->id,
            'title' => 'Foundations',
            'description' => 'Opening studies',
            'sort_order' => 1,
        ]);
        $completedLesson = $this->lesson($module, 'The Word', 'the-word', 1);
        $this->lesson($module, 'The Letter', 'the-letter', 2);
        LessonProgress::query()->create([
            'enrollment_id' => $enrollment->id,
            'lesson_id' => $completedLesson->id,
            'completed_at' => now()->subHour(),
        ]);
        $lockedModule = CourseModule::query()->create([
            'course_id' => $course->id,
            'title' => 'Later studies',
            'available_at' => now()->addWeek(),
            'sort_order' => 2,
        ]);
        $this->lesson($lockedModule, 'Locked Lesson', 'locked-lesson', 1);

        CourseAssignment::query()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Romans Reflection',
            'instructions' => 'Write a short reflection.',
            'due_at' => now()->addDay(),
            'is_published' => true,
        ]);
        $journal = CourseAssignment::query()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Journal Entry',
            'instructions' => 'Submit your journal.',
            'due_at' => now()->addDays(2),
            'is_published' => true,
        ]);
        AssignmentSubmission::query()->create([
            'course_assignment_id' => $journal->id,
            'user_id' => $student->id,
            'body' => 'My journal notes.',
            'submitted_at' => now()->subHours(2),
            'status' => 'submitted',
        ]);
        $essay = CourseAssignment::query()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Marked Essay',
            'instructions' => 'Write an essay.',
            'is_published' => true,
        ]);
        AssignmentSubmission::query()->create([
            'course_assignment_id' => $essay->id,
            'user_id' => $student->id,
            'body' => 'The essay.',
            'submitted_at' => now()->subDays(2),
            'status' => 'graded',
            'score' => 90,
            'graded_at' => now()->subDay(),
        ]);
        CourseAssignment::query()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Secret Assignment',
            'instructions' => 'Hidden draft.',
            'is_published' => false,
        ]);
        CourseSession::query()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Wednesday Chapel',
            'meeting_url' => 'https://example.test/chapel',
            'starts_at' => now()->addDay(),
            'duration_minutes' => 60,
        ]);
        CourseAnnouncement::factory()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Reading plan',
            'published_at' => now()->subHour(),
        ]);
        CourseAnnouncement::factory()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Future Notice',
            'published_at' => now()->addDay(),
        ]);
        $quiz = Assessment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Romans Quiz',
            'is_published' => true,
            'opens_at' => null,
            'closes_at' => null,
        ]);
        $attempt = AssessmentAttempt::factory()->create([
            'assessment_id' => $quiz->id,
            'user_id' => $student->id,
            'status' => 'in_progress',
            'started_at' => now(),
            'submitted_at' => null,
        ]);
        $passed = Assessment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Already Passed Quiz',
            'is_published' => true,
            'pass_percent' => 60,
            'attempts_allowed' => 1,
        ]);
        AssessmentAttempt::factory()->create([
            'assessment_id' => $passed->id,
            'user_id' => $student->id,
            'status' => 'graded',
            'submitted_at' => now()->subDay(),
            'graded_at' => now()->subDay(),
            'score' => 8,
            'points_possible' => 10,
        ]);
        Assessment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $teacher->id,
            'title' => 'Closed Quiz',
            'is_published' => true,
            'closes_at' => now()->subHour(),
        ]);
        CourseCertificate::factory()->create([
            'enrollment_id' => $enrollment->id,
            'certificate_number' => 'RBC-10000001',
            'issued_at' => now()->subDay(),
        ]);
        Course::factory()->create([
            'title' => 'New Catalogue Course',
            'summary' => 'A new study for the catalogue.',
            'is_published' => true,
            'sort_order' => 1,
        ]);
        Course::factory()->create([
            'title' => 'Draft Only Course',
            'is_published' => false,
        ]);
        $other = User::factory()->create(['name' => 'Other Learner']);
        $otherCourse = Course::factory()->create(['title' => 'Hebrews Intensive']);
        Enrollment::factory()->create([
            'user_id' => $other->id,
            'course_id' => $otherCourse->id,
        ]);
        AssignmentSubmission::query()->create([
            'course_assignment_id' => $journal->id,
            'user_id' => $other->id,
            'body' => 'Private notes from another learner',
            'submitted_at' => now()->subHour(),
            'status' => 'submitted',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Student dashboard')
            ->assertSee('Amina Learner')
            ->assertSee('50%')
            ->assertSee('1 of 2 lessons')
            ->assertDontSee('1 of 3')
            ->assertSee('Romans Study')
            ->assertSee('Romans Reflection')
            ->assertSee('To submit')
            ->assertSee('1 assignment still to submit')
            ->assertSee('Journal Entry')
            ->assertSee('Awaiting feedback')
            ->assertSee('Wednesday Chapel')
            ->assertSee('Reading plan')
            ->assertSee('Romans Quiz')
            ->assertSee('Continue quiz')
            ->assertSee(route('student.assessments.attempt', $attempt), false)
            ->assertSee('RBC-10000001')
            ->assertSee('New Catalogue Course')
            ->assertSee('Quizzes and exams')
            ->assertDontSee('Locked Lesson')
            ->assertDontSee('Secret Assignment')
            ->assertDontSee('Future Notice')
            ->assertDontSee('Closed Quiz')
            ->assertDontSee('Draft Only Course')
            ->assertDontSee('Private notes from another learner')
            ->assertDontSee('Other Learner');
    }

    public function test_dashboard_shows_an_empty_learning_state(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('No courses yet')
            ->assertSee('Nothing is due right now')
            ->assertSee('No certificates yet')
            ->assertSee('Nothing to report yet');
    }

    private function lesson(CourseModule $module, string $title, string $slug, int $sortOrder): Lesson
    {
        return Lesson::query()->create([
            'course_module_id' => $module->id,
            'title' => $title,
            'slug' => $slug,
            'summary' => $title,
            'content' => 'Lesson content.',
            'sort_order' => $sortOrder,
            'is_preview' => false,
        ]);
    }
}
