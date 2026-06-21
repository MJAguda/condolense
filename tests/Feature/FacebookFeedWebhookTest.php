<?php

use App\Actions\ClassifyPostAction;
use App\Models\FacebookPage;
use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->feedPayload = fn (
        string $pageId,
        string $commentId,
        string $fromId,
        string $fromName,
        string $message,
        ?int $createdTime = null,
    ) => [
        'object' => 'page',
        'entry' => [[
            'id' => $pageId,
            'time' => $createdTime ?? now()->timestamp,
            'changes' => [[
                'field' => 'feed',
                'value' => [
                    'item' => 'comment',
                    'comment_id' => $commentId,
                    'message' => $message,
                    'from' => ['id' => $fromId, 'name' => $fromName],
                    'created_time' => $createdTime ?? now()->timestamp,
                ],
            ]],
        ]],
    ];

    $this->agent = User::factory()->create();

    FacebookPage::factory()->create([
        'user_id' => $this->agent->id,
        'page_id' => 'page_123',
        'page_name' => 'Test Realty Page',
        'page_access_token' => 'fake-token',
    ]);
});

test('valid feed comment creates a post and classifies it', function () {
    $this->mock(ClassifyPostAction::class)
        ->shouldReceive('execute')
        ->once()
        ->andReturnUsing(fn ($post) => $post);

    $this->postJson(route('webhook.facebook.receive'), ($this->feedPayload)(
        pageId: 'page_123',
        commentId: 'comment_001',
        fromId: 'user_456',
        fromName: 'Maria Santos',
        message: 'Looking for a 1BR condo in Makati, budget is around 5M PHP.',
    ))->assertOk()->assertSee('EVENT_RECEIVED');

    expect(Post::count())->toBe(1);
    $post = Post::first();
    expect($post->user_id)->toBe($this->agent->id);
    expect($post->source)->toBe('facebook');
    expect($post->source_id)->toBe('facebook_comment_comment_001');
    expect($post->author_name)->toBe('Maria Santos');
    expect($post->facebook_sender_id)->toBe('user_456');
    expect($post->page_name)->toBe('Test Realty Page');
});

test('comment shorter than 30 characters is skipped', function () {
    $this->mock(ClassifyPostAction::class)->shouldNotReceive('execute');

    $this->postJson(route('webhook.facebook.receive'), ($this->feedPayload)(
        pageId: 'page_123',
        commentId: 'comment_short',
        fromId: 'user_456',
        fromName: 'Juan dela Cruz',
        message: 'Nice post!',
    ))->assertOk();

    $this->assertDatabaseCount('posts', 0);
});

test('duplicate comment by source_id is skipped', function () {
    Post::factory()->create([
        'user_id' => $this->agent->id,
        'source_id' => 'facebook_comment_comment_dup',
    ]);

    $this->mock(ClassifyPostAction::class)->shouldNotReceive('execute');

    $this->postJson(route('webhook.facebook.receive'), ($this->feedPayload)(
        pageId: 'page_123',
        commentId: 'comment_dup',
        fromId: 'user_456',
        fromName: 'Juan dela Cruz',
        message: 'I am interested in buying a condo in BGC area.',
    ))->assertOk();

    $this->assertDatabaseCount('posts', 1);
});

test('comment from the page itself is skipped', function () {
    $this->mock(ClassifyPostAction::class)->shouldNotReceive('execute');

    $this->postJson(route('webhook.facebook.receive'), ($this->feedPayload)(
        pageId: 'page_123',
        commentId: 'comment_echo',
        fromId: 'page_123',
        fromName: 'My Realty Page',
        message: 'Thank you for your interest in our condo units available in BGC.',
    ))->assertOk();

    $this->assertDatabaseCount('posts', 0);
});

test('feed event for unknown page is skipped gracefully', function () {
    $this->mock(ClassifyPostAction::class)->shouldNotReceive('execute');

    $this->postJson(route('webhook.facebook.receive'), ($this->feedPayload)(
        pageId: 'unknown_page',
        commentId: 'comment_999',
        fromId: 'user_456',
        fromName: 'Unknown',
        message: 'Looking for a condo to buy in Ortigas area, budget 4M.',
    ))->assertOk()->assertSee('EVENT_RECEIVED');

    $this->assertDatabaseCount('posts', 0);
});
