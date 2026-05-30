<?php

namespace Tests\Feature;

use App\Actions\ClassifyPostAction;
use App\Actions\PullFacebookPostsAction;
use App\Models\Post;
use App\Models\User;
use App\Services\FacebookService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PullFacebookPostsActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pagePostsResponse(array $posts = []): array
    {
        return ['data' => $posts];
    }

    private function commentsResponse(array $comments = []): array
    {
        return ['data' => $comments];
    }

    private function pagePost(string $id = 'post_1'): array
    {
        return [
            'id' => "123_{$id}",
            'message' => 'New condo units available at BGC Tower.',
            'created_time' => '2026-05-28T08:00:00+0000',
            'permalink_url' => "https://www.facebook.com/permalink/{$id}",
        ];
    }

    private function comment(string $id = 'comment_1', string $message = 'Hi, I am looking to buy a 1BR condo in BGC. Budget is around 6M PHP.'): array
    {
        return [
            'id' => $id,
            'message' => $message,
            'from' => ['id' => 'user_99', 'name' => 'Juan dela Cruz'],
            'created_time' => '2026-05-28T09:00:00+0000',
        ];
    }

    private function agentWithPage(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'facebook_page_id' => 'page_123',
            'facebook_page_access_token' => 'fake-page-token',
        ], $overrides));
    }

    private function fakeGraphApi(array $posts = [], array $comments = []): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://graph.facebook.com/v20.0/*/posts*' => Http::response($this->pagePostsResponse($posts), 200),
            'https://graph.facebook.com/v20.0/*/comments*' => Http::response($this->commentsResponse($comments), 200),
        ]);
    }

    private function action(): PullFacebookPostsAction
    {
        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->method('execute')->willReturnArgument(0);

        return new PullFacebookPostsAction(app(FacebookService::class), $classify);
    }

    public function test_pulls_comments_and_creates_posts_with_agent_user_id(): void
    {
        $agent = $this->agentWithPage();

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment()],
        );

        $result = $this->action()->execute(classifyImmediately: false);

        $this->assertSame(1, $result['pulled']);

        $post = Post::first();
        $this->assertNotNull($post);
        $this->assertSame($agent->id, $post->user_id);
        $this->assertSame('facebook', $post->source);
        $this->assertSame('facebook_comment_comment_1', $post->source_id);
        $this->assertSame('Juan dela Cruz', $post->author_name);
    }

    public function test_skips_comments_under_30_characters(): void
    {
        $this->agentWithPage();

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment('c1', 'Too short.')],
        );

        $result = $this->action()->execute(classifyImmediately: false);

        $this->assertSame(0, $result['pulled']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_updates_existing_post_for_same_agent_without_creating_duplicate(): void
    {
        $agent = $this->agentWithPage();

        Post::factory()->create([
            'user_id' => $agent->id,
            'source_id' => 'facebook_comment_comment_1',
            'author_name' => 'Old Name',
        ]);

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment()],
        );

        $result = $this->action()->execute(classifyImmediately: false);

        $this->assertSame(0, $result['pulled']);
        $this->assertDatabaseCount('posts', 1);
        $this->assertSame('Juan dela Cruz', Post::first()->author_name);
    }

    public function test_creates_separate_posts_per_agent_when_sharing_the_same_page(): void
    {
        $agentA = $this->agentWithPage(['facebook_page_id' => 'shared_page']);
        $agentB = $this->agentWithPage(['facebook_page_id' => 'shared_page', 'facebook_page_access_token' => 'token-b']);

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment()],
        );

        $result = $this->action()->execute(classifyImmediately: false);

        // 2 posts pulled — one per agent
        $this->assertSame(2, $result['pulled']);
        $this->assertDatabaseCount('posts', 2);

        $sourceIds = Post::pluck('source_id')->unique();
        $this->assertCount(1, $sourceIds); // same Facebook comment

        $userIds = Post::pluck('user_id')->sort()->values()->all();
        $this->assertSame([$agentA->id, $agentB->id], $userIds);
    }

    public function test_fetches_page_once_when_multiple_agents_share_it(): void
    {
        $this->agentWithPage(['facebook_page_id' => 'shared_page']);
        $this->agentWithPage(['facebook_page_id' => 'shared_page', 'facebook_page_access_token' => 'token-b']);

        Http::preventStrayRequests();
        Http::fake([
            'https://graph.facebook.com/v20.0/*/posts*' => Http::response($this->pagePostsResponse([$this->pagePost()]), 200),
            'https://graph.facebook.com/v20.0/*/comments*' => Http::response($this->commentsResponse([$this->comment()]), 200),
        ]);

        $this->action()->execute(classifyImmediately: false);

        // posts endpoint called once, comments endpoint called once — not twice per agent
        Http::assertSentCount(2);
    }

    public function test_skips_agents_without_facebook_page_token(): void
    {
        User::factory()->create([
            'facebook_page_id' => null,
            'facebook_page_access_token' => null,
        ]);

        Http::preventStrayRequests();

        $result = $this->action()->execute(classifyImmediately: false);

        $this->assertSame(0, $result['pulled']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_skips_agents_with_page_id_but_no_token(): void
    {
        User::factory()->create([
            'facebook_page_id' => 'page_123',
            'facebook_page_access_token' => null,
        ]);

        Http::preventStrayRequests();

        $result = $this->action()->execute(classifyImmediately: false);

        $this->assertSame(0, $result['pulled']);
    }

    public function test_classifies_when_classify_immediately_is_true(): void
    {
        $this->agentWithPage();

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment()],
        );

        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->expects($this->once())->method('execute')->willReturnArgument(0);

        $action = new PullFacebookPostsAction(app(FacebookService::class), $classify);
        $action->execute(classifyImmediately: true);
    }

    public function test_counts_classification_failures(): void
    {
        $this->agentWithPage();

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment()],
        );

        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->method('execute')->willThrowException(new \RuntimeException('Groq down'));

        $action = new PullFacebookPostsAction(app(FacebookService::class), $classify);
        $result = $action->execute(classifyImmediately: true);

        $this->assertSame(1, $result['pulled']);
        $this->assertSame(1, $result['failed']);
    }

    public function test_reclassifies_existing_unclassified_post_when_classify_immediately_is_true(): void
    {
        $agent = $this->agentWithPage();

        Post::factory()->create([
            'user_id' => $agent->id,
            'source_id' => 'facebook_comment_comment_1',
            'ai_signal' => 'unclassified',
        ]);

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment()],
        );

        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->expects($this->once())->method('execute')->willReturnArgument(0);

        $action = new PullFacebookPostsAction(app(FacebookService::class), $classify);
        $result = $action->execute(classifyImmediately: true);

        $this->assertSame(0, $result['pulled']);
        $this->assertSame(1, $result['classified']);
    }

    public function test_does_not_reclassify_already_classified_post(): void
    {
        $agent = $this->agentWithPage();

        Post::factory()->create([
            'user_id' => $agent->id,
            'source_id' => 'facebook_comment_comment_1',
            'ai_signal' => 'buyer',
        ]);

        $this->fakeGraphApi(
            posts: [$this->pagePost()],
            comments: [$this->comment()],
        );

        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->expects($this->never())->method('execute');

        $action = new PullFacebookPostsAction(app(FacebookService::class), $classify);
        $result = $action->execute(classifyImmediately: true);

        $this->assertSame(0, $result['pulled']);
        $this->assertSame(0, $result['classified']);
    }
}
