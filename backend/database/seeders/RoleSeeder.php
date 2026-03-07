<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        collect([
            ['name' => 'admin', 'description' => 'System administrator'],
            ['name' => 'coordinator', 'description' => 'OJT program coordinator'],
            ['name' => 'supervisor', 'description' => 'Internship supervisor'],
            ['name' => 'student', 'description' => 'Student intern'],
            ['name' => 'intern', 'description' => 'Intern user alias'],
        ])->each(fn (array $role) => Role::query()->updateOrCreate(['name' => $role['name']], $role));
    }
}
