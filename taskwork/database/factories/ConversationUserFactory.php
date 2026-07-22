<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationUserFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'user_id' => User::factory(),
            'role' => fake()->randomElement(["owner","member"]),
            'last_read_message_id' => Message::factory(),
            'is_muted' => fake()->boolean(),
            'joined_at' => fake()->dateTime(),
        ];
    }
}
