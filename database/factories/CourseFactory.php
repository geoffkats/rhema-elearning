<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraphs(3, true),
            'level' => 'Certificate',
            'duration_label' => fake()->randomElement(['8 weeks', '12 weeks', 'One semester']),
            'is_published' => true,
            'sort_order' => 0,
        ];
    }
}
