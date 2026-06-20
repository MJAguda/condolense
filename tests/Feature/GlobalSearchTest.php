<?php

use App\Models\Lead;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('returns no results for query under 2 characters', function () {
    Lead::factory()->create(['user_id' => $this->user->id, 'author_name' => 'Alice Brown']);

    $this->actingAs($this->user);

    Livewire::test('global-search')
        ->set('search', 'A')
        ->assertDontSee('Alice Brown');
});

test('returns leads matching author_name', function () {
    Lead::factory()->create(['user_id' => $this->user->id, 'author_name' => 'Alice Brown']);

    $this->actingAs($this->user);

    Livewire::test('global-search')
        ->set('search', 'Alice')
        ->assertSee('Alice Brown');
});

test('scopes results to authenticated user only', function () {
    $other = User::factory()->create();
    Lead::factory()->create(['user_id' => $other->id, 'author_name' => 'Alice Brown']);

    $this->actingAs($this->user);

    Livewire::test('global-search')
        ->set('search', 'Alice')
        ->assertDontSee('Alice Brown');
});

test('returns empty when no lead matches search', function () {
    Lead::factory()->create(['user_id' => $this->user->id, 'author_name' => 'Bob Smith']);

    $this->actingAs($this->user);

    Livewire::test('global-search')
        ->set('search', 'zzzzzz')
        ->assertDontSee('Bob Smith');
});
