<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Student;
use App\Models\Supervisor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OjtAssignment>
 */
class OjtAssignmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'supervisor_id' => Supervisor::factory(),
            'company_id' => Company::factory(),
            'start_date' => now()->subWeek(),
            'end_date' => now()->addMonths(4),
            'status' => 'active',
        ];
    }
}
