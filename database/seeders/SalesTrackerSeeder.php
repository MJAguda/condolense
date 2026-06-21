<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class SalesTrackerSeeder extends Seeder
{
    private array $projects = [
        ['name' => 'Avida Towers Asten', 'developer' => 'Avida Land', 'location' => 'Makati City'],
        ['name' => 'SMDC Air Residences', 'developer' => 'SM Development Corporation', 'location' => 'Makati City'],
        ['name' => 'Megaworld McKinley Hill Garden Villas', 'developer' => 'Megaworld Corporation', 'location' => 'Taguig City'],
        ['name' => 'DMCI Lumiere Residences', 'developer' => 'DMCI Homes', 'location' => 'Pasig City'],
    ];

    private array $saleRecords = [
        ['project_name' => 'Avida Towers Asten', 'unit_type' => '2br'],
        ['project_name' => 'SMDC Air Residences', 'unit_type' => '1br'],
        ['project_name' => 'Megaworld McKinley Hill Garden Villas', 'unit_type' => '3br'],
        ['project_name' => 'DMCI Lumiere Residences', 'unit_type' => 'studio'],
        ['project_name' => 'Rockwell Primrose', 'unit_type' => '2br'],
        ['project_name' => 'Alveo High Park West', 'unit_type' => '1br'],
    ];

    public function run(): void
    {
        $user = User::first() ?? User::factory()->create([
            'name' => 'Demo Agent',
            'email' => 'agent@condolense.test',
        ]);

        foreach ($this->projects as $data) {
            $project = Project::create(['user_id' => $user->id, ...$data]);
            $this->seedUnits($project);
        }

        foreach ($this->saleRecords as $record) {
            $this->seedSale($user->id, $record['project_name'], $record['unit_type']);
        }
    }

    private function seedUnits(Project $project): void
    {
        $types = ['studio', '1br', '2br', '3br'];
        $statuses = ['available', 'available', 'available', 'reserved', 'sold'];

        foreach (range(1, fake()->numberBetween(4, 8)) as $i) {
            $type = fake()->randomElement($types);

            [$area, $tcp] = match ($type) {
                'studio' => [fake()->randomFloat(2, 22, 30), fake()->numberBetween(3_000_000, 5_500_000)],
                '1br' => [fake()->randomFloat(2, 30, 45), fake()->numberBetween(5_000_000, 8_000_000)],
                '2br' => [fake()->randomFloat(2, 45, 65), fake()->numberBetween(7_500_000, 12_000_000)],
                '3br' => [fake()->randomFloat(2, 65, 90), fake()->numberBetween(11_000_000, 18_000_000)],
            };

            $floor = fake()->numberBetween(5, 40);

            Unit::create([
                'project_id' => $project->id,
                'unit_number' => $floor.fake()->numerify('##'),
                'floor_number' => $floor,
                'unit_type' => $type,
                'floor_area' => $area,
                'total_contract_price' => $tcp,
                'status' => fake()->randomElement($statuses),
            ]);
        }
    }

    private function seedSale(int $userId, string $projectName, string $unitType): void
    {
        $tcp = match ($unitType) {
            'studio' => fake()->numberBetween(3_000_000, 5_000_000),
            '1br' => fake()->numberBetween(5_000_000, 8_000_000),
            '2br' => fake()->numberBetween(7_500_000, 12_000_000),
            '3br' => fake()->numberBetween(11_000_000, 18_000_000),
            default => fake()->numberBetween(5_000_000, 10_000_000),
        };

        $units = fake()->numberBetween(1, 2);
        $rate = fake()->randomElement([0.03, 0.04, 0.05, 0.055]);
        $incentive = (int) (fake()->optional(0.5)->numberBetween(0, 100_000) ?? 0);

        Sale::create([
            'user_id' => $userId,
            'lead_id' => null,
            'client_name' => fake()->name(),
            'project_name' => $projectName,
            'unit_type' => $unitType,
            'units_sold' => $units,
            'tcp_per_unit' => $tcp,
            'commission_rate' => $rate,
            'incentive_per_unit' => $incentive,
            'commission_amount' => $tcp * $units * $rate,
            'grand_total' => ($tcp * $units * $rate) + ($incentive * $units),
        ]);
    }
}
