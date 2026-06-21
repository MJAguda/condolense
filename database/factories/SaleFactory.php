<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        $unitType = fake()->randomElement(['studio', '1br', '2br', '3br', 'other']);
        $tcpPerUnit = fake()->numberBetween(3_000_000, 15_000_000);
        $unitsSold = fake()->numberBetween(1, 3);
        $commissionRate = fake()->randomElement([0.03, 0.04, 0.05, 0.055, 0.06]);
        $incentivePerUnit = fake()->optional(0.6)->numberBetween(0, 100_000) ?? 0;

        $commissionAmount = $tcpPerUnit * $unitsSold * $commissionRate;
        $grandTotal = $commissionAmount + ($incentivePerUnit * $unitsSold);

        return [
            'user_id' => User::factory(),
            'lead_id' => null,
            'client_name' => fake()->name(),
            'project_name' => fake()->randomElement([
                'Avida Towers BGC', 'Smdc Light Residences', 'One Eastwood Avenue',
                'Rockwell Primrose', 'Megaworld Forbes Town', 'Alveo High Park',
            ]),
            'unit_type' => $unitType,
            'units_sold' => $unitsSold,
            'tcp_per_unit' => $tcpPerUnit,
            'commission_rate' => $commissionRate,
            'incentive_per_unit' => $incentivePerUnit,
            'commission_amount' => $commissionAmount,
            'grand_total' => $grandTotal,
        ];
    }
}
