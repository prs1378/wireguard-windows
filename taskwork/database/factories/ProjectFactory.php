<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'color' => fake()->regexify('[A-Za-z0-9]{7}'),
            'avatar_text' => fake()->regexify('[A-Za-z0-9]{3}'),
            'description' => fake()->text(),
            'is_archived' => fake()->boolean(),
            'created_by' => User::factory()->create()->created_by,
        ];
    }
}
