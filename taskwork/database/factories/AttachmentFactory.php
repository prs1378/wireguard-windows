<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'attachable_type' => fake()->word(),
            'attachable_id' => fake()->randomNumber(),
            'uploader_id' => User::factory(),
            'disk' => fake()->regexify('[A-Za-z0-9]{40}'),
            'path' => fake()->word(),
            'original_name' => fake()->regexify('[A-Za-z0-9]{190}'),
            'mime' => fake()->regexify('[A-Za-z0-9]{120}'),
            'size' => fake()->randomNumber(),
        ];
    }
}
