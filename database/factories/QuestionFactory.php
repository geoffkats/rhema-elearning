<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'created_by' => User::factory(),
            'course_id' => null,
            'type' => 'single_choice',
            'prompt' => fake()->sentence(),
            'options' => ['Grace', 'Works', 'Tradition', 'Wealth'],
            'correct_answers' => [0],
            'explanation' => fake()->sentence(),
            'scripture_reference' => 'Ephesians 2:8',
            'points' => 1,
            'is_published' => true,
        ];
    }
}
