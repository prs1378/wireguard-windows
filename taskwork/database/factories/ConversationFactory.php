<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'type' => fake()->randomElement(["direct","group","project"]),
            'name' => fake()->name(),
            'avatar' => fake()->word(),
            'color' => fake()->regexify('[A-Za-z0-9]{7}'),
            'project_id' => Project::factory(),
            'direct_key' => fake()->regexify('[A-Za-z0-9]{80}'),
            'pinned_message_id' => fake()->randomNumber(),
            'created_by' => User::factory()->create()->created_by,
        ];
    }
}
