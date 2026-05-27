<?php

namespace Tests\Feature;

use App\Actions\MatchLeadToUnitsAction;
use App\Models\Post;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MatchLeadToUnitsActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private MatchLeadToUnitsAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(MatchLeadToUnitsAction::class);
    }

    private function agentWithProject(string $location = 'BGC, Taguig'): array
    {
        $agent = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $agent->id, 'location' => $location]);

        return [$agent, $project];
    }

    public function test_returns_available_units_matching_budget(): void
    {
        [$agent, $project] = $this->agentWithProject();

        Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
        Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 9_000_000]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_budget_max' => 6_000_000,
            'ai_unit_type' => null,
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(1, $results);
        $this->assertEquals(5_000_000, $results->first()->total_contract_price);
    }

    public function test_returns_units_matching_unit_type(): void
    {
        [$agent, $project] = $this->agentWithProject();

        Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
        Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '2br', 'total_contract_price' => 5_000_000]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_unit_type' => '1br',
            'ai_budget_max' => null,
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(1, $results);
        $this->assertSame('1br', $results->first()->unit_type);
    }

    public function test_returns_units_matching_location(): void
    {
        [$agent, $bgcProject] = $this->agentWithProject('BGC, Taguig');
        $makatiProject = Project::factory()->create(['user_id' => $agent->id, 'location' => 'Makati CBD']);

        Unit::factory()->available()->create(['project_id' => $bgcProject->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);
        Unit::factory()->available()->create(['project_id' => $makatiProject->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_locations' => ['BGC'],
            'ai_unit_type' => null,
            'ai_budget_max' => null,
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(1, $results);
        $this->assertSame($bgcProject->id, $results->first()->project->id);
    }

    public function test_matches_location_when_ai_term_is_more_specific_than_stored_location(): void
    {
        [$agent, $project] = $this->agentWithProject('Mandaluyong');

        Unit::factory()->available()->create(['project_id' => $project->id, 'unit_type' => '1br', 'total_contract_price' => 5_000_000]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_locations' => ['Mandaluyong City'],
            'ai_unit_type' => null,
            'ai_budget_max' => null,
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(1, $results);
        $this->assertSame($project->id, $results->first()->project->id);
    }

    public function test_excludes_reserved_and_sold_units(): void
    {
        [$agent, $project] = $this->agentWithProject();

        Unit::factory()->reserved()->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);
        Unit::factory()->sold()->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);
        Unit::factory()->available()->create(['project_id' => $project->id, 'total_contract_price' => 5_000_000]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_budget_max' => null,
            'ai_unit_type' => null,
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(1, $results);
        $this->assertSame('available', $results->first()->status);
    }

    public function test_returns_at_most_3_matches(): void
    {
        [$agent, $project] = $this->agentWithProject();

        Unit::factory()->available()->count(5)->create([
            'project_id' => $project->id,
            'total_contract_price' => 5_000_000,
        ]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_budget_max' => null,
            'ai_unit_type' => null,
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(3, $results);
    }

    public function test_returns_empty_when_no_units_match(): void
    {
        [$agent, $project] = $this->agentWithProject();

        Unit::factory()->available()->create([
            'project_id' => $project->id,
            'unit_type' => '3br',
            'total_contract_price' => 15_000_000,
        ]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_budget_max' => 6_000_000,
            'ai_unit_type' => '1br',
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(0, $results);
    }

    public function test_returns_empty_for_non_buyer_signal(): void
    {
        [$agent, $project] = $this->agentWithProject();

        Unit::factory()->available()->count(3)->create(['project_id' => $project->id]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'noise',
            'ai_budget_max' => null,
            'ai_unit_type' => null,
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(0, $results);
    }

    public function test_does_not_return_units_belonging_to_other_agents(): void
    {
        [$agent] = $this->agentWithProject();
        [$otherAgent, $otherProject] = $this->agentWithProject('BGC, Taguig');

        Unit::factory()->available()->create([
            'project_id' => $otherProject->id,
            'total_contract_price' => 5_000_000,
        ]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_budget_max' => null,
            'ai_unit_type' => null,
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertCount(0, $results);
    }

    public function test_eager_loads_project_relationship(): void
    {
        [$agent, $project] = $this->agentWithProject();

        Unit::factory()->available()->create([
            'project_id' => $project->id,
            'total_contract_price' => 5_000_000,
        ]);

        $post = Post::factory()->create([
            'user_id' => $agent->id,
            'ai_signal' => 'buyer',
            'ai_budget_max' => null,
            'ai_unit_type' => null,
            'ai_locations' => [],
        ]);

        $results = $this->action->execute($post, $agent);

        $this->assertTrue($results->first()->relationLoaded('project'));
        $this->assertNotNull($results->first()->project->name);
    }
}
