<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorkspaceMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => User::factory(),
            'job_title' => fake()->regexify('[A-Za-z0-9]{120}'),
            'role' => fake()->randomElement(["owner","admin","member"]),
            'status_message' => fake()->regexify('[A-Za-z0-9]{190}'),
        ];
    }
}
