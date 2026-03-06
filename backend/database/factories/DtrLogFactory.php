<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DtrLog>
 */
class DtrLogFactory extends Factory
{
    public function definition(): array
    {
        $timeIn = now()->subHours(8);
        $timeOut = now();

        return [
            'student_id' => Student::factory(),
            'date' => now()->toDateString(),
            'time_in' => $timeIn,
            'time_out' => $timeOut,
            'total_hours' => 8,
            'location_lat' => 14.599512,
            'location_lng' => 120.984222,
            'remarks' => fake()->sentence(),
            'status' => 'pending',
            'is_late' => false,
        ];
    }
}
