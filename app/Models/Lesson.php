<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['course_module_id', 'title', 'slug', 'summary', 'content', 'video_url', 'duration_minutes', 'sort_order', 'is_preview'])]
class Lesson extends Model
{
    protected function casts(): array
    {
        return ['is_preview' => 'boolean'];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(LessonResource::class)->latest();
    }
}
