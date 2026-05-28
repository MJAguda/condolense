<?php

namespace Tests\Feature;

use App\Actions\DraftOutreachAction;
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
        $post = Post::factory()->buyer()->create(['content' => 'Looking for a 1BR condo in BGC. Budget 6M.']);

        $lead = app(DraftOutreachAction::class)->execute($post, $agent);

        $this->assertSame('Hi! I saw your post about looking for a condo in BGC.', $lead->drafted_message);
        $this->assertSame($post->id, $lead->post_id);
    }

    public function test_filipino_post_stores_drafted_message(): void
    {
        $this->fakeGroq('Kumusta! Nakita ko yung post mo tungkol sa condo sa BGC.');

        $agent = User::factory()->create();
        $post = Post::factory()->buyer()->create(['content' => 'Naghahanap ako ng 1BR condo sa BGC. Budget ko ay 6M.']);

        $lead = app(DraftOutreachAction::class)->execute($post, $agent);

        $this->assertSame('Kumusta! Nakita ko yung post mo tungkol sa condo sa BGC.', $lead->drafted_message);
        $this->assertSame($post->id, $lead->post_id);
    }

    public function test_with_outreach_sample_creates_lead(): void
    {
        $this->fakeGroq('Hi there!');

        $agent = User::factory()->create(['outreach_sample' => 'Hi, I noticed your post...']);
        $post = Post::factory()->buyer()->create(['content' => 'Looking for a condo.']);

        $lead = app(DraftOutreachAction::class)->execute($post, $agent);

        $this->assertNotNull($lead->drafted_message);
        $this->assertSame($post->id, $lead->post_id);
    }
}
