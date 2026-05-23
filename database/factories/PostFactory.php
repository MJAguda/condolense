<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'source' => fake()->randomElement(['reddit', 'telegram']),
            'source_id' => fake()->unique()->bothify('reddit_????##########'),
            'source_url' => fake()->url(),
            'author_name' => fake()->userName(),
            'content' => fake()->paragraph(),
            'posted_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'ai_signal' => 'unclassified',
            'ai_score' => 0,
        ];
    }

    public function buyer(): static
    {
        return $this->state([
            'ai_signal' => 'buyer',
            'ai_score' => fake()->numberBetween(60, 100),
            'ai_locations' => fake()->randomElements(['BGC', 'Makati', 'Ortigas', 'Pasig', 'Taguig'], 2),
            'ai_unit_type' => fake()->randomElement(['studio', '1br', '2br', '3br']),
            'ai_urgency' => fake()->randomElement(['high', 'medium', 'low']),
            'ai_classified_at' => now(),
        ]);
    }

    public function seller(): static
    {
        return $this->state([
            'ai_signal' => 'seller',
            'ai_score' => fake()->numberBetween(40, 80),
            'ai_classified_at' => now(),
        ]);
    }

    public function noise(): static
    {
        return $this->state([
            'ai_signal' => 'noise',
            'ai_score' => fake()->numberBetween(0, 30),
            'ai_classified_at' => now(),
        ]);
    }

    public function reddit(): static
    {
        return $this->state(fn () => [
            'source' => 'reddit',
            'source_id' => 'reddit_'.fake()->bothify('??########'),
            'source_url' => 'https://reddit.com/r/phinvest/comments/'.fake()->bothify('??????/post'),
            'author_name' => fake()->userName(),
        ]);
    }

    public function telegram(): static
    {
        $channel = fake()->randomElement(['condoph', 'manilacondo', 'BGCForSale']);

        return $this->state([
            'source' => 'telegram',
            'source_id' => "telegram_{$channel}_".fake()->numberBetween(1, 9999),
            'source_url' => "https://t.me/{$channel}/".fake()->numberBetween(1, 9999),
            'author_name' => "@{$channel}",
        ]);
    }

    public function unread(): static
    {
        return $this->state(['read_at' => null]);
    }

    public function read(): static
    {
        return $this->state(['read_at' => now()]);
    }
}
