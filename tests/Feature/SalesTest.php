<?php

use App\Models\Sale;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
});

// ── Access ────────────────────────────────────────────────────────────────────

test('sales page requires authentication', fn () => $this->get(route('sales'))->assertRedirect(route('login')));

test('authenticated user can view sales page', fn () => $this->actingAs($this->user)->get(route('sales'))->assertOk());

// ── Create ────────────────────────────────────────────────────────────────────

test('user can record a sale', function () {
    Livewire::actingAs($this->user)
        ->test('sales')
        ->call('openAdd')
        ->set('client_name', 'Juan dela Cruz')
        ->set('project_name', 'Avida BGC')
        ->set('unit_type', '2br')
        ->set('units_sold', 2)
        ->set('tcp_per_unit', 5_000_000)
        ->set('commission_rate', 5)
        ->set('incentive_per_unit', 50_000)
        ->call('save')
        ->assertHasNoErrors();

    $sale = Sale::where('user_id', $this->user->id)->first();
    expect($sale)->not->toBeNull()
        ->and($sale->client_name)->toBe('Juan dela Cruz')
        ->and($sale->units_sold)->toBe(2)
        ->and((float) $sale->tcp_per_unit)->toBe(5_000_000.0)
        ->and((float) $sale->commission_rate)->toBe(0.05);
});

test('commission_amount and grand_total are correctly computed on save', function () {
    Livewire::actingAs($this->user)
        ->test('sales')
        ->call('openAdd')
        ->set('client_name', 'Maria Santos')
        ->set('project_name', 'Rockwell Primrose')
        ->set('unit_type', '1br')
        ->set('units_sold', 1)
        ->set('tcp_per_unit', 4_000_000)
        ->set('commission_rate', 5)
        ->set('incentive_per_unit', 100_000)
        ->call('save');

    $sale = Sale::where('user_id', $this->user->id)->first();

    // commission = 4_000_000 * 1 * 0.05 = 200_000
    // grand_total = 200_000 + (100_000 * 1) = 300_000
    expect((float) $sale->commission_amount)->toBe(200_000.0)
        ->and((float) $sale->grand_total)->toBe(300_000.0);
});

test('sale creation validates required fields', function () {
    Livewire::actingAs($this->user)
        ->test('sales')
        ->call('openAdd')
        ->call('save')
        ->assertHasErrors(['client_name', 'project_name', 'tcp_per_unit', 'commission_rate']);
});

// ── Update ────────────────────────────────────────────────────────────────────

test('user can update a sale', function () {
    $sale = Sale::factory()->create(['user_id' => $this->user->id, 'client_name' => 'Old Name']);

    Livewire::actingAs($this->user)
        ->test('sales')
        ->call('openEdit', $sale->id)
        ->set('client_name', 'New Name')
        ->call('save')
        ->assertHasNoErrors();

    expect($sale->fresh()->client_name)->toBe('New Name');
});

// ── Delete ────────────────────────────────────────────────────────────────────

test('user can delete a sale', function () {
    $sale = Sale::factory()->create(['user_id' => $this->user->id]);

    Livewire::actingAs($this->user)
        ->test('sales')
        ->call('delete', $sale->id);

    expect(Sale::find($sale->id))->toBeNull();
});

// ── Ownership scoping ─────────────────────────────────────────────────────────

test('user cannot edit another users sale', function () {
    $other = User::factory()->create();
    $sale = Sale::factory()->create(['user_id' => $other->id]);

    Livewire::actingAs($this->user)
        ->test('sales')
        ->call('openEdit', $sale->id)
        ->assertForbidden();
});

test('user cannot delete another users sale', function () {
    $other = User::factory()->create();
    $sale = Sale::factory()->create(['user_id' => $other->id]);

    Livewire::actingAs($this->user)
        ->test('sales')
        ->call('delete', $sale->id)
        ->assertForbidden();
});

test('sales page only shows current users sales', function () {
    Sale::factory()->count(3)->create(['user_id' => $this->user->id]);
    Sale::factory()->count(2)->create();

    $component = Livewire::actingAs($this->user)->test('sales');

    expect($component->instance()->sales)->toHaveCount(3);
});

// ── Stats ─────────────────────────────────────────────────────────────────────

test('stat bar aggregates are scoped to authenticated user', function () {
    Sale::factory()->create([
        'user_id' => $this->user->id,
        'units_sold' => 2,
        'tcp_per_unit' => 5_000_000,
        'commission_amount' => 500_000,
        'grand_total' => 600_000,
    ]);
    Sale::factory()->create([
        'user_id' => $this->user->id,
        'units_sold' => 1,
        'tcp_per_unit' => 3_000_000,
        'commission_amount' => 150_000,
        'grand_total' => 150_000,
    ]);
    Sale::factory()->count(5)->create();

    $component = Livewire::actingAs($this->user)->test('sales');
    $stats = $component->instance()->stats;

    expect($stats['transactions'])->toBe(2)
        ->and($stats['units_sold'])->toBe(3)
        ->and($stats['earnings'])->toBe(750_000.0);
});
