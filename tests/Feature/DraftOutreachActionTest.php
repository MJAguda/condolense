<?php

namespace Tests\Feature;

use App\Actions\DraftOutreachAction;
use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use App\Services\GroqService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DraftOutreachActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fakeGroq(string $content): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response(
                ['choices' => [['message' => ['content' => $content]]]],
                200,
            ),
        ]);
    }

    public function test_outreach_system_prompt_instructs_language_matching(): void
    {
        $this->fakeGroq('Hello!');

        app(GroqService::class)->draftOutreach('Looking for a condo.', '');

        Http::assertSent(function (Request $request) {
            $system = $request['messages'][0]['content'] ?? '';

            return str_contains($system, 'detect the language')
                && str_contains($system, 'English post')
                && str_contains($system, 'Filipino');
        });
    }

    public function test_english_post_stores_drafted_message(): void
    {
        $this->fakeGroq('Hi! I saw your post about looking for a condo in BGC.');

        $agent = User::factory()->create();
        $post = Post::factory()->buyer()->create([
            'content' => 'Looking for a 1BR condo in BGC. Budget 6M.',
            'source' => 'reddit',
            'author_name' => 'test_buyer',
        ]);

        $lead = app(DraftOutreachAction::class)->execute($post, $agent);

        $this->assertSame('Hi! I saw your post about looking for a condo in BGC.', $lead->drafted_message);
        $this->assertSame(Lead::contactKeyFor($post), $lead->contact_key);
        $this->assertNotNull($lead->drafted_at);
        $this->assertSame($post->fresh()->lead_id, $lead->id);
    }

    public function test_filipino_post_stores_drafted_message(): void
    {
        $this->fakeGroq('Kumusta! Nakita ko yung post mo tungkol sa condo sa BGC.');

        $agent = User::factory()->create();
        $post = Post::factory()->buyer()->create([
            'content' => 'Naghahanap ako ng 1BR condo sa BGC. Budget ko ay 6M.',
            'source' => 'reddit',
            'author_name' => 'test_buyer_ph',
        ]);

        $lead = app(DraftOutreachAction::class)->execute($post, $agent);

        $this->assertSame('Kumusta! Nakita ko yung post mo tungkol sa condo sa BGC.', $lead->drafted_message);
        $this->assertSame(Lead::contactKeyFor($post), $lead->contact_key);
    }

    public function test_with_outreach_sample_creates_lead(): void
    {
        $this->fakeGroq('Hi there!');

        $agent = User::factory()->create(['outreach_sample' => 'Hi, I noticed your post...']);
        $post = Post::factory()->buyer()->create([
            'content' => 'Looking for a condo.',
            'source' => 'reddit',
            'author_name' => 'sample_buyer',
        ]);

        $lead = app(DraftOutreachAction::class)->execute($post, $agent);

        $this->assertNotNull($lead->drafted_message);
        $this->assertSame(Lead::contactKeyFor($post), $lead->contact_key);
    }

    public function test_same_buyer_on_multiple_posts_reuses_lead(): void
    {
        $this->fakeGroq('Hi!');

        $agent = User::factory()->create();
        $post1 = Post::factory()->buyer()->create(['source' => 'reddit', 'author_name' => 'buyer_x']);
        $post2 = Post::factory()->buyer()->create(['source' => 'reddit', 'author_name' => 'buyer_x']);

        $lead1 = app(DraftOutreachAction::class)->execute($post1, $agent);

        Http::fake([
            'https://api.groq.com/*' => Http::response(
                ['choices' => [['message' => ['content' => 'Hi again!']]]],
                200,
            ),
        ]);

        $lead2 = app(DraftOutreachAction::class)->execute($post2, $agent);

        $this->assertSame($lead1->id, $lead2->id);
        $this->assertSame($post1->fresh()->lead_id, $lead1->id);
        $this->assertSame($post2->fresh()->lead_id, $lead2->id);
    }
}
