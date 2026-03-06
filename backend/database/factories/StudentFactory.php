<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'school' => fake()->company().' University',
            'course' => 'BS Information Technology',
            'required_hours' => 500,
            'completed_hours' => fake()->numberBetween(0, 300),
            'internship_status' => 'active',
        ];
    }
}
