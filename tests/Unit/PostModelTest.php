<?php

namespace Tests\Unit;

use App\Models\Post;
use PHPUnit\Framework\TestCase;

class PostModelTest extends TestCase
{
    // ── isBuyerSignal ─────────────────────────────────────────────────────────

    public function test_is_buyer_signal_returns_true_for_buyer(): void
    {
        $post = new Post(['ai_signal' => 'buyer']);
        $this->assertTrue($post->isBuyerSignal());
    }

    public function test_is_buyer_signal_returns_false_for_non_buyer(): void
    {
        foreach (['seller', 'noise', 'unclassified'] as $signal) {
            $post = new Post(['ai_signal' => $signal]);
            $this->assertFalse($post->isBuyerSignal(), "Expected false for signal '{$signal}'");
        }
    }

    // ── isClassified ──────────────────────────────────────────────────────────

    public function test_is_classified_returns_false_for_unclassified(): void
    {
        $post = new Post(['ai_signal' => 'unclassified']);
        $this->assertFalse($post->isClassified());
    }

    public function test_is_classified_returns_true_for_any_known_signal(): void
    {
        foreach (['buyer', 'seller', 'noise'] as $signal) {
            $post = new Post(['ai_signal' => $signal]);
            $this->assertTrue($post->isClassified(), "Expected true for signal '{$signal}'");
        }
    }

    // ── sourceUrl ─────────────────────────────────────────────────────────────

    public function test_source_url_returns_stored_url_when_present(): void
    {
        $post = new Post([
            'source' => 'reddit',
            'source_url' => 'https://reddit.com/r/phinvest/comments/abc123/post',
        ]);
        $this->assertSame('https://reddit.com/r/phinvest/comments/abc123/post', $post->sourceUrl());
    }

    public function test_source_url_computes_telegram_url_from_source_id(): void
    {
        $post = new Post([
            'source' => 'telegram',
            'source_id' => 'telegram_condoph_42',
            'source_url' => null,
        ]);
        $this->assertSame('https://t.me/condoph/42', $post->sourceUrl());
    }

    public function test_source_url_returns_null_for_reddit_without_stored_url(): void
    {
        $post = new Post([
            'source' => 'reddit',
            'source_id' => 'reddit_abc123',
            'source_url' => null,
        ]);
        $this->assertNull($post->sourceUrl());
    }

    public function test_source_url_returns_null_for_malformed_telegram_source_id(): void
    {
        $post = new Post([
            'source' => 'telegram',
            'source_id' => 'telegram_condoph',
            'source_url' => null,
        ]);
        $this->assertNull($post->sourceUrl());
    }
}
