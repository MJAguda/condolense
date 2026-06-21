<?php

namespace Database\Factories;

use App\Models\FacebookPage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FacebookPage>
 */
class FacebookPageFactory extends Factory
{
    protected $model = FacebookPage::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'page_id' => fake()->unique()->numerify('page_##########'),
            'page_name' => fake()->company().' Realty',
            'page_access_token' => fake()->sha256(),
        ];
    }
}
