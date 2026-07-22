<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'user_id' => User::factory(),
            'type' => fake()->randomElement(["call_in","call_out","meeting","note"]),
            'report' => fake()->text(),
            'happened_at' => fake()->dateTime(),
            'led_to_sale' => fake()->boolean(),
            'invoice_amount' => fake()->randomNumber(),
            'invoice_date' => fake()->date(),
        ];
    }
}
