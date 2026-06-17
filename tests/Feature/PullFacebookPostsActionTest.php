<?php

use App\Actions\ClassifyPostAction;
use App\Actions\PullFacebookPostsAction;
use App\Models\Post;
use App\Models\User;
use App\Services\FacebookService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->pagePost = fn (string $id = 'post_1') => [
        'id' => "123_{$id}",
        'message' => 'New condo units available at BGC Tower.',
        'created_time' => '2026-05-28T08:00:00+0000',
        'permalink_url' => "https://www.facebook.com/permalink/{$id}",
    ];
    $this->comment = fn (string $id = 'comment_1', string $message = 'Hi, I am looking to buy a 1BR condo in BGC. Budget is around 6M PHP.') => [
        'id' => $id,
        'message' => $message,
        'from' => ['id' => 'user_99', 'name' => 'Juan dela Cruz'],
        'created_time' => '2026-05-28T09:00:00+0000',
    ];
    $this->agentWithPage = fn (array $overrides = []) => User::factory()->create(array_merge([
        'facebook_page_id' => 'page_123',
        'facebook_page_access_token' => 'fake-page-token',
    ], $overrides));
    $this->fakeGraphApi = function (array $posts = [], array $comments = []) {
        Http::preventStrayRequests();
        Http::fake([
            'https://graph.facebook.com/v20.0/*/posts*' => Http::response(['data' => $posts], 200),
            'https://graph.facebook.com/v20.0/*/comments*' => Http::response(['data' => $comments], 200),
        ]);
    };
    $this->action = fn () => new PullFacebookPostsAction(
        app(FacebookService::class),
        tap($this->createMock(ClassifyPostAction::class), fn ($m) => $m->method('execute')->willReturnArgument(0)),
    );
});

test('pulls comments and creates posts with agent user id', function () {
    $agent = ($this->agentWithPage)();
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)()]);

    $result = ($this->action)()->execute(classifyImmediately: false);

    expect($result['pulled'])->toBe(1);
    $post = Post::first();
    expect($post)->not->toBeNull();
    expect($post->user_id)->toBe($agent->id);
    expect($post->source)->toBe('facebook');
    expect($post->source_id)->toBe('facebook_comment_comment_1');
    expect($post->author_name)->toBe('Juan dela Cruz');
});

test('skips comments under 30 characters', function () {
    ($this->agentWithPage)();
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)('c1', 'Too short.')]);

    $result = ($this->action)()->execute(classifyImmediately: false);

    expect($result['pulled'])->toBe(0);
    $this->assertDatabaseCount('posts', 0);
});

test('updates existing post for same agent without creating duplicate', function () {
    $agent = ($this->agentWithPage)();
    Post::factory()->create(['user_id' => $agent->id, 'source_id' => 'facebook_comment_comment_1', 'author_name' => 'Old Name']);
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)()]);

    $result = ($this->action)()->execute(classifyImmediately: false);

    expect($result['pulled'])->toBe(0);
    $this->assertDatabaseCount('posts', 1);
    expect(Post::first()->author_name)->toBe('Juan dela Cruz');
});

test('creates separate posts per agent when sharing the same page', function () {
    $agentA = ($this->agentWithPage)(['facebook_page_id' => 'shared_page']);
    $agentB = ($this->agentWithPage)(['facebook_page_id' => 'shared_page', 'facebook_page_access_token' => 'token-b']);
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)()]);

    $result = ($this->action)()->execute(classifyImmediately: false);

    expect($result['pulled'])->toBe(2);
    $this->assertDatabaseCount('posts', 2);
    expect(Post::pluck('source_id')->unique())->toHaveCount(1);
    expect(Post::pluck('user_id')->sort()->values()->all())->toBe([$agentA->id, $agentB->id]);
});

test('fetches page once when multiple agents share it', function () {
    ($this->agentWithPage)(['facebook_page_id' => 'shared_page']);
    ($this->agentWithPage)(['facebook_page_id' => 'shared_page', 'facebook_page_access_token' => 'token-b']);

    Http::preventStrayRequests();
    Http::fake([
        'https://graph.facebook.com/v20.0/*/posts*' => Http::response(['data' => [($this->pagePost)()]], 200),
        'https://graph.facebook.com/v20.0/*/comments*' => Http::response(['data' => [($this->comment)()]], 200),
    ]);

    ($this->action)()->execute(classifyImmediately: false);

    Http::assertSentCount(2);
});

test('skips agents without facebook page token', function () {
    User::factory()->create(['facebook_page_id' => null, 'facebook_page_access_token' => null]);
    Http::preventStrayRequests();

    $result = ($this->action)()->execute(classifyImmediately: false);

    expect($result['pulled'])->toBe(0);
    $this->assertDatabaseCount('posts', 0);
});

test('skips agents with page id but no token', function () {
    User::factory()->create(['facebook_page_id' => 'page_123', 'facebook_page_access_token' => null]);
    Http::preventStrayRequests();

    expect(($this->action)()->execute(classifyImmediately: false)['pulled'])->toBe(0);
});

test('classifies when classify immediately is true', function () {
    ($this->agentWithPage)();
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)()]);

    $classify = $this->createMock(ClassifyPostAction::class);
    $classify->expects($this->once())->method('execute')->willReturnArgument(0);

    (new PullFacebookPostsAction(app(FacebookService::class), $classify))->execute(classifyImmediately: true);
});

test('counts classification failures', function () {
    ($this->agentWithPage)();
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)()]);

    $classify = $this->createMock(ClassifyPostAction::class);
    $classify->method('execute')->willThrowException(new RuntimeException('Groq down'));

    $result = (new PullFacebookPostsAction(app(FacebookService::class), $classify))->execute(classifyImmediately: true);

    expect($result['pulled'])->toBe(1);
    expect($result['failed'])->toBe(1);
});

test('reclassifies existing unclassified post when classify immediately is true', function () {
    $agent = ($this->agentWithPage)();
    Post::factory()->create(['user_id' => $agent->id, 'source_id' => 'facebook_comment_comment_1', 'ai_signal' => 'unclassified']);
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)()]);

    $classify = $this->createMock(ClassifyPostAction::class);
    $classify->expects($this->once())->method('execute')->willReturnArgument(0);

    $result = (new PullFacebookPostsAction(app(FacebookService::class), $classify))->execute(classifyImmediately: true);

    expect($result['pulled'])->toBe(0);
    expect($result['classified'])->toBe(1);
});

test('does not reclassify already classified post', function () {
    $agent = ($this->agentWithPage)();
    Post::factory()->create(['user_id' => $agent->id, 'source_id' => 'facebook_comment_comment_1', 'ai_signal' => 'buyer']);
    ($this->fakeGraphApi)(posts: [($this->pagePost)()], comments: [($this->comment)()]);

    $classify = $this->createMock(ClassifyPostAction::class);
    $classify->expects($this->never())->method('execute');

    $result = (new PullFacebookPostsAction(app(FacebookService::class), $classify))->execute(classifyImmediately: true);

    expect($result['pulled'])->toBe(0);
    expect($result['classified'])->toBe(0);
});
