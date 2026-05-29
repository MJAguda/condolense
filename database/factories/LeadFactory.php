<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        $source = fake()->randomElement(['reddit', 'telegram', 'facebook']);
        $authorName = fake()->userName();

        return [
            'user_id' => User::factory(),
            'contact_key' => $source.':'.$authorName,
            'source' => $source,
            'author_name' => $authorName,
            'status' => fake()->randomElement(['new', 'contacted', 'replied', 'qualified', 'converted', 'dismissed']),
            'drafted_message' => fake()->optional()->paragraph(),
            'drafted_at' => null,
            'read_at' => null,
            'notes' => fake()->optional()->sentence(),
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

    public function drafted(): static
    {
        return $this->state([
            'drafted_message' => fake()->paragraph(),
            'drafted_at' => now(),
        ]);
    }
}
