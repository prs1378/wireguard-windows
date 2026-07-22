<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LetterRecipientFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'letter_id' => Letter::factory(),
            'user_id' => User::factory(),
            'kind' => fake()->randomElement(["to","cc"]),
            'read_at' => fake()->dateTime(),
        ];
    }
}
