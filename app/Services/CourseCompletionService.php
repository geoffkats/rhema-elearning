<?php

namespace App\Services;

use App\Models\AssessmentAttempt;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;

class CourseCompletionService
{
    public function isComplete(Enrollment $enrollment): bool
    {
        $course = $enrollment->course()->with('modules.lessons')->firstOrFail();
        $lessonIds = $course->modules->flatMap->lessons->pluck('id');
        if ($lessonIds->isEmpty()) {
            return false;
        }

        $completedLessonCount = $enrollment->lessonProgress()->whereNotNull('completed_at')->whereIn('lesson_id', $lessonIds)->count();
        if ($completedLessonCount < $lessonIds->count()) {
            return false;
        }

        $assignmentIds = $course->assignments()->where('is_published', true)->pluck('id');
        if ($assignmentIds->isNotEmpty() && AssignmentSubmission::query()
            ->where('user_id', $enrollment->user_id)
            ->whereIn('course_assignment_id', $assignmentIds)
            ->where('status', 'graded')
            ->count() < $assignmentIds->count()) {
            return false;
        }

        $assessments = $course->assessments()->where('is_published', true)->get(['id', 'pass_percent']);
        if ($assessments->isEmpty()) {
            return true;
        }

        $gradedAttempts = AssessmentAttempt::query()
            ->where('user_id', $enrollment->user_id)
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->where('status', 'graded')
            ->get(['assessment_id', 'score', 'points_possible'])
            ->groupBy('assessment_id');

        foreach ($assessments as $assessment) {
            $hasPassingAttempt = $gradedAttempts->get($assessment->id, collect())->contains(
                fn (AssessmentAttempt $attempt): bool => (float) $attempt->points_possible > 0
                    && (((float) $attempt->score / (float) $attempt->points_possible) * 100) >= $assessment->pass_percent,
            );
            if (! $hasPassingAttempt) {
                return false;
            }
        }

        return true;
    }
}
