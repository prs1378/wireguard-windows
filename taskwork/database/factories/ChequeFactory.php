<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChequeFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'amount' => fake()->randomNumber(),
            'due_date' => fake()->date(),
            'status' => fake()->randomElement(["pending","passed","bounced"]),
            'description' => fake()->text(),
        ];
    }
}
