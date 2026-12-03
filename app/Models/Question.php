<?php

namespace App\Models;

use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['created_by', 'course_id', 'type', 'prompt', 'options', 'correct_answers', 'explanation', 'scripture_reference', 'bible_translation', 'scripture_passage', 'points', 'is_published'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['options' => 'array', 'correct_answers' => 'array', 'is_published' => 'boolean'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function assessments(): BelongsToMany
    {
        return $this->belongsToMany(Assessment::class)->withPivot(['sort_order', 'points'])->withTimestamps();
    }
}
