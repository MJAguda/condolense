<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(['studio', '1br', '2br', '3br']);
        $floorArea = match ($type) {
            'studio' => fake()->randomFloat(2, 22, 35),
            '1br' => fake()->randomFloat(2, 35, 55),
            '2br' => fake()->randomFloat(2, 55, 80),
            '3br' => fake()->randomFloat(2, 80, 130),
        };
        $tcp = fake()->numberBetween(2_500_000, 20_000_000);

        return [
            'project_id' => Project::factory(),
            'unit_type' => $type,
            'floor_area' => $floorArea,
            'floor_number' => fake()->optional(0.8)->numberBetween(3, 45),
            'building' => fake()->optional(0.5)->randomElement(['Tower A', 'Tower B', 'North Wing', 'South Wing']),
            'unit_number' => fake()->optional(0.7)->bothify('##0#'),
            'total_contract_price' => $tcp,
            'payment_scheme' => fake()->optional(0.8)->randomElement([
                'Bank financing available, 10% downpayment',
                'In-house financing, 20% DP spread over 36 months',
                'Spot cash with 5% discount',
                'PAG-IBIG financing, 5% DP',
            ]),
            'monthly_amortization' => fake()->optional(0.8)->numberBetween(10_000, 80_000),
            'downpayment' => fake()->optional(0.7)->numberBetween(200_000, 2_000_000),
            'downpayment_terms' => fake()->optional(0.6)->randomElement([
                '10% spread over 24 months',
                '20% lump sum',
                '5% upon reservation, balance on turnover',
            ]),
            'status' => fake()->randomElement(['available', 'available', 'reserved', 'sold']),
            'raw_text' => null,
            'ai_extracted' => false,
            'ai_approved' => true,
            'owner_name' => null,
            'owner_email' => null,
            'owner_phone' => null,
            'owner_address' => null,
            'co_owner_name' => null,
            'contract_number' => null,
            'contract_date' => null,
            'turnover_date' => null,
            'contract_notes' => null,
        ];
    }

    public function available(): static
    {
        return $this->state(['status' => 'available']);
    }

    public function reserved(): static
    {
        return $this->state(['status' => 'reserved']);
    }

    public function sold(): static
    {
        return $this->state(['status' => 'sold']);
    }

    public function aiExtracted(): static
    {
        return $this->state(['ai_extracted' => true, 'ai_approved' => true]);
    }

    public function withOwner(): static
    {
        return $this->state([
            'owner_name' => fake()->name(),
            'owner_email' => fake()->safeEmail(),
            'owner_phone' => fake()->numerify('09#########'),
            'owner_address' => fake()->address(),
            'co_owner_name' => fake()->optional(0.4)->name(),
            'contract_number' => 'CTS-'.fake()->numerify('######'),
            'contract_date' => fake()->dateTimeBetween('-2 years', '-1 month')->format('Y-m-d'),
            'turnover_date' => fake()->optional(0.7)->dateTimeBetween('now', '+3 years')?->format('Y-m-d'),
            'contract_notes' => fake()->optional(0.5)->sentence(),
        ]);
    }
}
