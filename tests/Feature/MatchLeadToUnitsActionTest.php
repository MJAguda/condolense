<?php

use App\Actions\MatchLeadToUnitsAction;
use App\Models\Post;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;

beforeEach(function () {
    $this->action = app(MatchLeadToUnitsAction::class);
    $this->agentWithProject = function (string $location = 'BGC, Taguig'): array {
        $agent = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $agent->id, 'location' => $location]);

        return [$agent, $project];
    };
});

test('returns available units matching budget', function () {
    [$agent, $project] = ($this->agentWithProject)();
    Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
    Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 9_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_budget_max' => 6_000_000, 'ai_unit_type' => null, 'ai_locations' => []]);
    $results = $this->action->execute($post, $agent);
    expect($results)->toHaveCount(1);
    expect($results->first()->total_contract_price)->toEqual(5_000_000);
});

test('returns units matching unit type', function () {
    [$agent, $project] = ($this->agentWithProject)();
    Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
    Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '2br', 'total_contract_price' => 5_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_unit_type' => '1br', 'ai_budget_max' => null, 'ai_locations' => []]);
    $results = $this->action->execute($post, $agent);
    expect($results)->toHaveCount(1);
    expect($results->first()->unit_type)->toBe('1br');
});

test('returns units matching location', function () {
    [$agent, $bgcProject] = ($this->agentWithProject)('BGC, Taguig');
    $makatiProject = Project::factory()->create(['user_id' => $agent->id, 'location' => 'Makati CBD']);
    Unit::factory()->available()->create(['project_id' => $bgcProject->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
    Unit::factory()->available()->create(['project_id' => $makatiProject->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_locations' => ['BGC'], 'ai_unit_type' => null, 'ai_budget_max' => null]);
    $results = $this->action->execute($post, $agent);
    expect($results)->toHaveCount(1);
    expect($results->first()->project->id)->toBe($bgcProject->id);
});

test('matches location when ai term is more specific than stored location', function () {
    [$agent, $project] = ($this->agentWithProject)('Mandaluyong');
    Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_locations' => ['Mandaluyong City'], 'ai_unit_type' => null, 'ai_budget_max' => null]);
    $results = $this->action->execute($post, $agent);
    expect($results)->toHaveCount(1);
    expect($results->first()->project->id)->toBe($project->id);
});

test('excludes reserved and sold units', function () {
    [$agent, $project] = ($this->agentWithProject)();
    Unit::factory()->reserved()->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);
    Unit::factory()->sold()->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);
    Unit::factory()->available()->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_budget_max' => null, 'ai_unit_type' => null, 'ai_locations' => []]);
    $results = $this->action->execute($post, $agent);
    expect($results)->toHaveCount(1);
    expect($results->first()->status)->toBe('available');
});

test('returns at most 3 matches', function () {
    [$agent, $project] = ($this->agentWithProject)();
    Unit::factory()->available()->count(5)->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_budget_max' => null, 'ai_unit_type' => null, 'ai_locations' => []]);
    expect($this->action->execute($post, $agent))->toHaveCount(3);
});

test('returns empty when no units match', function () {
    [$agent, $project] = ($this->agentWithProject)();
    Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '3br', 'total_contract_price' => 15_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_budget_max' => 6_000_000, 'ai_unit_type' => '1br', 'ai_locations' => []]);
    expect($this->action->execute($post, $agent))->toHaveCount(0);
});

test('returns empty for non-buyer signal', function () {
    [$agent, $project] = ($this->agentWithProject)();
    Unit::factory()->available()->count(3)->create(['project_id' => $project->id]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'noise', 'ai_budget_max' => null, 'ai_unit_type' => null, 'ai_locations' => []]);
    expect($this->action->execute($post, $agent))->toHaveCount(0);
});

test('does not return units belonging to other agents', function () {
    [$agent] = ($this->agentWithProject)();
    [, $otherProject] = ($this->agentWithProject)('BGC, Taguig');
    Unit::factory()->available()->create(['project_id' => $otherProject->id, 'total_contract_price' => 5_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_budget_max' => null, 'ai_unit_type' => null, 'ai_locations' => []]);
    expect($this->action->execute($post, $agent))->toHaveCount(0);
});

test('eager loads project relationship', function () {
    [$agent, $project] = ($this->agentWithProject)();
    Unit::factory()->available()->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);
    $post = Post::factory()->create(['user_id' => $agent->id, 'ai_signal' => 'buyer', 'ai_budget_max' => null, 'ai_unit_type' => null, 'ai_locations' => []]);
    $results = $this->action->execute($post, $agent);
    expect($results->first()->relationLoaded('project'))->toBeTrue();
    expect($results->first()->project->name)->not->toBeNull();
});
