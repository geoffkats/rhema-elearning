<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseAnnouncement>
 */
class CourseAnnouncementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'created_by' => User::factory(),
            'title' => fake()->sentence(5),
            'body' => fake()->paragraph(),
            'published_at' => now(),
        ];
    }
}
