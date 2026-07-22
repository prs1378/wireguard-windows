<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class LetterFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'number' => fake()->regexify('[A-Za-z0-9]{30}'),
            'year_jalali' => fake()->numberBetween(-1000, 1000),
            'seq' => fake()->numberBetween(-10000, 10000),
            'subject' => fake()->regexify('[A-Za-z0-9]{190}'),
            'body' => fake()->text(),
            'from_user_id' => User::factory(),
            'reply_to_id' => Letter::factory(),
            'forwarded_from_id' => Letter::factory(),
            'status' => fake()->randomElement(["draft","sent","archived"]),
        ];
    }
}
