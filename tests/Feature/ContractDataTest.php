<?php

use App\Models\Project;
use App\Models\Unit;
use App\Models\User;

test('agent can save unit with owner and contract fields', function () {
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
    expect($unit)->not->toBeNull();
    expect($unit->owner_name)->toBe('Juan dela Cruz');
    expect($unit->owner_email)->toBe('juan@example.com');
    expect($unit->owner_phone)->toBe('09171234567');
    expect($unit->co_owner_name)->toBe('Maria dela Cruz');
    expect($unit->contract_number)->toBe('CTS-2024-001');
    expect($unit->contract_date->format('Y-m-d'))->toBe('2024-03-15');
    expect($unit->turnover_date->format('Y-m-d'))->toBe('2026-06-30');
    expect($unit->contract_notes)->toBe('Agent agreed to paint walls before turnover.');
});

test('unit owner fields are optional', function () {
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
    expect($unit)->not->toBeNull();
    expect($unit->owner_name)->toBeNull();
    expect($unit->contract_number)->toBeNull();
    expect($unit->contract_date)->toBeNull();
});

test('owner email must be valid', function () {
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
});

test('with owner factory state produces valid data', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $unit = Unit::factory()->for($project)->reserved()->withOwner()->create();

    expect($unit->owner_name)->not->toBeNull();
    expect($unit->owner_phone)->not->toBeNull();
    expect($unit->contract_number)->not->toBeNull();
    expect($unit->contract_date)->not->toBeNull();
    expect($unit->status)->toBe('reserved');
});

test('unauthorized user cannot update another agents unit', function () {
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

    expect($unit->fresh()->owner_name)->toBeNull();
});
