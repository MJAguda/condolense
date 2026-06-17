<?php

use App\Actions\ClassifyPostAction;
use App\Models\Post;
use App\Services\GroqService;

beforeEach(function () {
    $this->mockGroq = fn (array $result) => tap(
        $this->createMock(GroqService::class),
        fn ($m) => $m->method('classify')->willReturn($result),
    );

    $this->classifyWith = fn (array $groqResult): Post => (new ClassifyPostAction(($this->mockGroq)($groqResult)))->execute(
        Post::factory()->create(['content' => 'test post'])
    );
});

// ── Location normalization ────────────────────────────────────────────────────

test('normalizes Mandaluyong City to Mandaluyong', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['Mandaluyong City'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['Mandaluyong']);
});

test('normalizes Fort Bonifacio to BGC', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['Fort Bonifacio'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['BGC']);
});

test('normalizes QC to Quezon City', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['QC'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['Quezon City']);
});

test('normalizes Makati CBD to Makati', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['Makati CBD'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['Makati']);
});

test('normalizes Cebu to Cebu City', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['Cebu'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['Cebu City']);
});

test('passes through already canonical location', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['Taguig'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['Taguig']);
});

test('omits unrecognized locations', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['Somewhere Unknown'], 'score' => 80]);
    expect($post->ai_locations)->toBe([]);
});

test('deduplicates locations that map to same canonical', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['BGC', 'Fort Bonifacio', 'Bonifacio Global City'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['BGC']);
});

test('normalizes multiple locations', function () {
    $post = ($this->classifyWith)(['signal' => 'buyer', 'locations' => ['QC', 'Makati CBD', 'Fort Bonifacio'], 'score' => 80]);
    expect($post->ai_locations)->toBe(['Quezon City', 'Makati', 'BGC']);
});

// ── General classification storage ───────────────────────────────────────────

test('stores all fields from groq result', function () {
    $post = ($this->classifyWith)([
        'signal' => 'buyer',
        'budget_min' => 3_000_000,
        'budget_max' => 6_000_000,
        'locations' => ['BGC'],
        'unit_type' => '1br',
        'urgency' => 'high',
        'score' => 85,
        'profile' => 'Looking for 1BR in BGC.',
    ]);

    expect($post->ai_signal)->toBe('buyer');
    expect($post->ai_budget_min)->toBe(3_000_000);
    expect($post->ai_budget_max)->toBe(6_000_000);
    expect($post->ai_locations)->toBe(['BGC']);
    expect($post->ai_unit_type)->toBe('1br');
    expect($post->ai_urgency)->toBe('high');
    expect($post->ai_score)->toBe(85);
    expect($post->ai_classified_at)->not->toBeNull();
});

test('defaults to unclassified when groq returns empty', function () {
    $post = ($this->classifyWith)([]);
    expect($post->ai_signal)->toBe('unclassified');
    expect($post->ai_locations)->toBe([]);
});
