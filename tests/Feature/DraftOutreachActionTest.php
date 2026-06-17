<?php

use App\Actions\DraftOutreachAction;
use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use App\Services\GroqService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->fakeGroq = fn (string $reply) => Http::fake([
        'https://api.groq.com/*' => Http::response(
            ['choices' => [['message' => ['content' => $reply]]]],
            200,
        ),
    ]);
});

test('outreach system prompt instructs language matching', function () {
    ($this->fakeGroq)('Hello!');

    app(GroqService::class)->draftOutreach('Looking for a condo.', '');

    Http::assertSent(function (Request $request) {
        $prompt = $request['messages'][0]['content'] ?? '';

        return str_contains($prompt, 'language')
            && str_contains($prompt, 'English')
            && str_contains($prompt, 'Filipino');
    });
});

test('english post stores drafted message', function () {
    ($this->fakeGroq)('Hi! I saw your post about looking for a condo in BGC.');

    $user = User::factory()->create();
    $post = Post::factory()->buyer()->create([
        'content' => 'Looking for a 1BR condo in BGC. Budget 6M.',
        'source' => 'facebook',
        'author_name' => 'test_buyer',
    ]);

    $lead = app(DraftOutreachAction::class)->execute($post, $user);

    expect($lead->drafted_message)->toBe('Hi! I saw your post about looking for a condo in BGC.');
    expect($lead->contact_key)->toBe(Lead::contactKeyFor($post));
    expect($lead->drafted_at)->not->toBeNull();
    expect($post->fresh()->lead_id)->toBe($lead->id);
});

test('filipino post stores drafted message', function () {
    ($this->fakeGroq)('Kumusta! Nakita ko yung post mo tungkol sa condo sa BGC.');

    $user = User::factory()->create();
    $post = Post::factory()->buyer()->create([
        'content' => 'Naghahanap ako ng 1BR condo sa BGC. Budget ko ay 6M.',
        'source' => 'facebook',
        'author_name' => 'test_buyer_ph',
    ]);

    $lead = app(DraftOutreachAction::class)->execute($post, $user);

    expect($lead->drafted_message)->toBe('Kumusta! Nakita ko yung post mo tungkol sa condo sa BGC.');
    expect($lead->contact_key)->toBe(Lead::contactKeyFor($post));
});

test('with outreach sample creates lead', function () {
    ($this->fakeGroq)('Hi there!');

    $user = User::factory()->create(['outreach_sample' => 'Hi, I noticed your post...']);
    $post = Post::factory()->buyer()->create([
        'content' => 'Looking for a condo.',
        'source' => 'facebook',
        'author_name' => 'sample_buyer',
    ]);

    $lead = app(DraftOutreachAction::class)->execute($post, $user);

    expect($lead->drafted_message)->not->toBeNull();
    expect($lead->contact_key)->toBe(Lead::contactKeyFor($post));
});

test('same buyer on multiple posts reuses lead', function () {
    ($this->fakeGroq)('Hi!');

    $user = User::factory()->create();
    $post1 = Post::factory()->buyer()->create(['source' => 'facebook', 'author_name' => 'buyer_x']);
    $post2 = Post::factory()->buyer()->create(['source' => 'facebook', 'author_name' => 'buyer_x']);

    $lead1 = app(DraftOutreachAction::class)->execute($post1, $user);

    Http::fake([
        'https://api.groq.com/*' => Http::response(
            ['choices' => [['message' => ['content' => 'Hi again!']]]],
            200,
        ),
    ]);

    $lead2 = app(DraftOutreachAction::class)->execute($post2, $user);

    expect($lead1->id)->toBe($lead2->id);
    expect($post1->fresh()->lead_id)->toBe($lead1->id);
    expect($post2->fresh()->lead_id)->toBe($lead1->id);
});
