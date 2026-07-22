<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'user_id' => User::factory(),
            'type' => fake()->randomElement(["text","file","image","video","poll","system","task"]),
            'body' => fake()->text(),
            'reply_to_id' => Message::factory(),
            'task_id' => Task::factory(),
            'meta' => '{}',
            'edited_at' => fake()->dateTime(),
        ];
    }
}
