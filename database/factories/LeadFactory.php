<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'user_id' => User::factory(),
            'status' => fake()->randomElement(['new', 'contacted', 'replied', 'qualified', 'converted', 'dismissed']),
            'drafted_message' => fake()->optional()->paragraph(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
