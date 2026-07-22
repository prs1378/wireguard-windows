<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'avatar_text' => fake()->regexify('[A-Za-z0-9]{3}'),
            'color' => fake()->regexify('[A-Za-z0-9]{7}'),
            'contact_name' => fake()->regexify('[A-Za-z0-9]{150}'),
            'phone' => fake()->phoneNumber(),
            'mobile' => fake()->regexify('[A-Za-z0-9]{30}'),
            'website' => fake()->regexify('[A-Za-z0-9]{190}'),
            'email' => fake()->safeEmail(),
            'address' => fake()->word(),
            'status' => fake()->randomElement(["active","pending","inactive"]),
            'owner_id' => User::factory(),
            'tags' => '{}',
            'contracts_value' => fake()->randomNumber(),
            'debt' => fake()->randomNumber(),
            'last_contact_at' => fake()->dateTime(),
        ];
    }
}
