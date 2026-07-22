<?php

namespace Database\Factories;

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskRecurrenceFactory extends Factory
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
            'title' => fake()->sentence(4),
            'description' => fake()->text(),
            'weight' => fake()->numberBetween(-8, 8),
            'assignee_ids' => '{}',
            'frequency' => fake()->randomElement(["daily","weekly","monthly"]),
            'time' => fake()->time(),
            'days_of_week' => '{}',
            'day_of_month' => fake()->numberBetween(-8, 8),
            'next_run_at' => fake()->date(),
            'is_active' => fake()->boolean(),
            'created_by' => User::factory()->create()->created_by,
        ];
    }
}
