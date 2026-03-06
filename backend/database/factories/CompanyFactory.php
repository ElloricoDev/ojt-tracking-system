<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_name' => fake()->company(),
            'address' => fake()->address(),
            'industry' => fake()->randomElement(['IT', 'Finance', 'Manufacturing', 'Services']),
            'contact_person' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
        ];
    }
}
