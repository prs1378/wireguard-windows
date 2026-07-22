<?php

namespace Database\Factories;

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\TaskRecurrence;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'project_id' => Project::factory(),
            'board_column_id' => BoardColumn::factory(),
            'creator_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->text(),
            'weight' => fake()->numberBetween(-8, 8),
            'priority' => fake()->randomElement(["normal","urgent","very_urgent"]),
            'start_date' => fake()->date(),
            'due_date' => fake()->date(),
            'reminder_at' => fake()->dateTime(),
            'reminder_sent' => fake()->boolean(),
            'position' => fake()->numberBetween(-10000, 10000),
            'completed_at' => fake()->dateTime(),
            'completed_by' => User::factory()->create()->completed_by,
            'recurrence_id' => TaskRecurrence::factory(),
        ];
    }
}
