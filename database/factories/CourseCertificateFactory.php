<?php

namespace Database\Factories;

use App\Models\CourseCertificate;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseCertificate>
 */
class CourseCertificateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'certificate_number' => 'RBC-'.fake()->unique()->numerify('########'),
            'issued_at' => now(),
        ];
    }
}
