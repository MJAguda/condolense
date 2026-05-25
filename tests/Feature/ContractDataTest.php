<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ContractDataTest extends TestCase
{
    use LazilyRefreshDatabase;

    // ── Unit owner & contract fields ──────────────────────────────────────────

    public function test_agent_can_save_unit_with_owner_and_contract_fields(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('projects.units.store', $project), [
                'unit_type' => '1br',
                'floor_area' => 42.5,
                'total_contract_price' => 6_500_000,
                'status' => 'reserved',
                'owner_name' => 'Juan dela Cruz',
                'owner_email' => 'juan@example.com',
                'owner_phone' => '09171234567',
                'owner_address' => '123 Main St, Quezon City',
                'co_owner_name' => 'Maria dela Cruz',
                'contract_number' => 'CTS-2024-001',
                'contract_date' => '2024-03-15',
                'turnover_date' => '2026-06-30',
                'contract_notes' => 'Agent agreed to paint walls before turnover.',
            ])
            ->assertRedirect();

        $unit = $project->units()->first();
        $this->assertNotNull($unit);
        $this->assertEquals('Juan dela Cruz', $unit->owner_name);
        $this->assertEquals('juan@example.com', $unit->owner_email);
        $this->assertEquals('09171234567', $unit->owner_phone);
        $this->assertEquals('Maria dela Cruz', $unit->co_owner_name);
        $this->assertEquals('CTS-2024-001', $unit->contract_number);
        $this->assertEquals('2024-03-15', $unit->contract_date->format('Y-m-d'));
        $this->assertEquals('2026-06-30', $unit->turnover_date->format('Y-m-d'));
        $this->assertEquals('Agent agreed to paint walls before turnover.', $unit->contract_notes);
    }

    public function test_unit_owner_fields_are_optional(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('projects.units.store', $project), [
                'unit_type' => 'studio',
                'floor_area' => 28.0,
                'total_contract_price' => 3_200_000,
                'status' => 'available',
            ])
            ->assertRedirect();

        $unit = $project->units()->first();
        $this->assertNotNull($unit);
        $this->assertNull($unit->owner_name);
        $this->assertNull($unit->contract_number);
        $this->assertNull($unit->contract_date);
    }

    public function test_owner_email_must_be_valid(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('projects.units.store', $project), [
                'unit_type' => '2br',
                'floor_area' => 60.0,
                'total_contract_price' => 9_000_000,
                'status' => 'sold',
                'owner_name' => 'Ana Reyes',
                'owner_email' => 'not-an-email',
            ])
            ->assertSessionHasErrors('owner_email');
    }

    public function test_with_owner_factory_state_produces_valid_data(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        $unit = Unit::factory()->for($project)->reserved()->withOwner()->create();

        $this->assertNotNull($unit->owner_name);
        $this->assertNotNull($unit->owner_phone);
        $this->assertNotNull($unit->contract_number);
        $this->assertNotNull($unit->contract_date);
        $this->assertEquals('reserved', $unit->status);
    }

    public function test_unauthorized_user_cannot_update_another_agents_unit(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $project = Project::factory()->for($owner)->create();
        $unit = Unit::factory()->for($project)->create();

        $this->actingAs($attacker)
            ->patch(route('projects.units.update', [$project, $unit]), [
                'unit_type' => '1br',
                'floor_area' => 42.5,
                'total_contract_price' => 6_500_000,
                'status' => 'sold',
                'owner_name' => 'Hacker Name',
            ])
            ->assertForbidden();

        $this->assertNull($unit->fresh()->owner_name);
    }
}
