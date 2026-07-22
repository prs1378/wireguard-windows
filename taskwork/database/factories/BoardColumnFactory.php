<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class BoardColumnFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => fake()->sentence(4),
            'color' => fake()->regexify('[A-Za-z0-9]{7}'),
            'position' => fake()->numberBetween(-1000, 1000),
            'is_default' => fake()->boolean(),
        ];
    }
}
