<?php

namespace Database\Factories;

use App\Models\MessengerThread;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessengerThread>
 */
class MessengerThreadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'facebook_thread_id' => 't_'.fake()->unique()->numerify('##########'),
            'facebook_message_id' => 'm_'.fake()->unique()->numerify('####################'),
            'sender_name' => fake()->name(),
            'sender_id' => fake()->numerify('##########'),
            'message' => fake()->sentence(),
            'received_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'unit_id' => null,
            'ai_reply' => null,
        ];
    }

    public function unread(): static
    {
        return $this->state(['read_at' => null]);
    }

    public function read(): static
    {
        return $this->state(['read_at' => now()]);
    }

    public function withUnit(): static
    {
        return $this->state(fn (array $attributes) => [
            'unit_id' => Unit::factory(),
        ]);
    }

    public function withReply(): static
    {
        return $this->state(fn (array $attributes) => [
            'ai_reply' => fake()->paragraph(),
        ]);
    }
}
