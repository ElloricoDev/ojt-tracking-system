<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DailyReport>
 */
class DailyReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'report_date' => now()->toDateString(),
            'description' => fake()->paragraph(),
            'tasks_completed' => fake()->paragraph(),
            'attachments' => [],
            'status' => 'submitted',
        ];
    }
}
