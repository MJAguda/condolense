<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    private static array $projects = [
        ['name' => 'One Eastwood Avenue', 'developer' => 'Megaworld'],
        ['name' => 'Uptown Parksuites', 'developer' => 'Megaworld'],
        ['name' => 'SMDC Green Residences', 'developer' => 'SM Development'],
        ['name' => 'Avida Towers Verte', 'developer' => 'Avida Land'],
        ['name' => 'Alveo Portico', 'developer' => 'Alveo Land'],
        ['name' => 'DMCI Lumiere Residences', 'developer' => 'DMCI Homes'],
        ['name' => 'Federal Land The Paddington Place', 'developer' => 'Federal Land'],
        ['name' => 'Robinsons Luxuria', 'developer' => 'Robinsons Land'],
    ];

    public function definition(): array
    {
        $project = fake()->randomElement(self::$projects);

        return [
            'user_id' => User::factory(),
            'name' => $project['name'],
            'developer' => $project['developer'],
            'location' => fake()->randomElement(['BGC, Taguig', 'Makati CBD', 'Ortigas, Pasig', 'Quezon City', 'Mandaluyong', 'Pasay']),
            'address' => fake()->streetAddress(),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
