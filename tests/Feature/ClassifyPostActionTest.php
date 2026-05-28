<?php

namespace Tests\Feature;

use App\Actions\ClassifyPostAction;
use App\Models\Post;
use App\Services\GroqService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ClassifyPostActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function mockGroq(array $result): GroqService
    {
        $groq = $this->createMock(GroqService::class);
        $groq->method('classify')->willReturn($result);

        return $groq;
    }

    private function classifyWith(array $groqResult): Post
    {
        $post = Post::factory()->create(['content' => 'test post']);

        return (new ClassifyPostAction($this->mockGroq($groqResult)))->execute($post);
    }

    // ── Location normalization ────────────────────────────────────────────────

    public function test_normalizes_mandaluyong_city_to_mandaluyong(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['Mandaluyong City'], 'score' => 80]);

        $this->assertSame(['Mandaluyong'], $post->ai_locations);
    }

    public function test_normalizes_fort_bonifacio_to_bgc(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['Fort Bonifacio'], 'score' => 80]);

        $this->assertSame(['BGC'], $post->ai_locations);
    }

    public function test_normalizes_qc_to_quezon_city(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['QC'], 'score' => 80]);

        $this->assertSame(['Quezon City'], $post->ai_locations);
    }

    public function test_normalizes_makati_cbd_to_makati(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['Makati CBD'], 'score' => 80]);

        $this->assertSame(['Makati'], $post->ai_locations);
    }

    public function test_normalizes_cebu_to_cebu_city(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['Cebu'], 'score' => 80]);

        $this->assertSame(['Cebu City'], $post->ai_locations);
    }

    public function test_passes_through_already_canonical_location(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['Taguig'], 'score' => 80]);

        $this->assertSame(['Taguig'], $post->ai_locations);
    }

    public function test_omits_unrecognized_locations(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['Somewhere Unknown'], 'score' => 80]);

        $this->assertSame([], $post->ai_locations);
    }

    public function test_deduplicates_locations_that_map_to_same_canonical(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['BGC', 'Fort Bonifacio', 'Bonifacio Global City'], 'score' => 80]);

        $this->assertSame(['BGC'], $post->ai_locations);
    }

    public function test_normalizes_multiple_locations(): void
    {
        $post = $this->classifyWith(['signal' => 'buyer', 'locations' => ['QC', 'Makati CBD', 'Fort Bonifacio'], 'score' => 80]);

        $this->assertSame(['Quezon City', 'Makati', 'BGC'], $post->ai_locations);
    }

    // ── General classification storage ───────────────────────────────────────

    public function test_stores_all_fields_from_groq_result(): void
    {
        $post = $this->classifyWith([
            'signal' => 'buyer',
            'budget_min' => 3_000_000,
            'budget_max' => 6_000_000,
            'locations' => ['BGC'],
            'unit_type' => '1br',
            'urgency' => 'high',
            'score' => 85,
            'profile' => 'Looking for 1BR in BGC.',
        ]);

        $this->assertSame('buyer', $post->ai_signal);
        $this->assertSame(3_000_000, $post->ai_budget_min);
        $this->assertSame(6_000_000, $post->ai_budget_max);
        $this->assertSame(['BGC'], $post->ai_locations);
        $this->assertSame('1br', $post->ai_unit_type);
        $this->assertSame('high', $post->ai_urgency);
        $this->assertSame(85, $post->ai_score);
        $this->assertNotNull($post->ai_classified_at);
    }

    public function test_defaults_to_unclassified_when_groq_returns_empty(): void
    {
        $post = $this->classifyWith([]);

        $this->assertSame('unclassified', $post->ai_signal);
        $this->assertSame([], $post->ai_locations);
    }
}
