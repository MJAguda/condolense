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
            'source' => 'facebook',
            'source_url' => 'https://facebook.com/permalink/12345',
        ]);
        $this->assertSame('https://facebook.com/permalink/12345', $post->sourceUrl());
    }

    public function test_source_url_returns_null_when_no_url_stored(): void
    {
        $post = new Post([
            'source' => 'facebook',
            'source_id' => 'facebook_abc123',
            'source_url' => null,
        ]);
        $this->assertNull($post->sourceUrl());
    }
}
