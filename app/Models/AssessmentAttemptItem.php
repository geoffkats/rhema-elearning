<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['assessment_attempt_id', 'question_id', 'prompt', 'type', 'explanation', 'scripture_reference', 'options', 'correct_answers', 'points', 'answer', 'selected_options', 'awarded_points', 'feedback', 'sort_order'])]
class AssessmentAttemptItem extends Model
{
    protected function casts(): array
    {
        return ['options' => 'array', 'correct_answers' => 'array', 'selected_options' => 'array'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AssessmentAttempt::class, 'assessment_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
