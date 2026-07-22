<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorkspaceInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'token' => fake()->regexify('[A-Za-z0-9]{64}'),
            'created_by' => User::factory()->create()->created_by,
            'role' => fake()->randomElement(["admin","member"]),
            'expires_at' => fake()->dateTime(),
            'uses_count' => fake()->numberBetween(-10000, 10000),
            'revoked_at' => fake()->dateTime(),
        ];
    }
}
