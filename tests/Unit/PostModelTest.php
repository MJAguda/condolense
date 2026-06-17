<?php

use App\Models\Post;

// ── isBuyerSignal ─────────────────────────────────────────────────────────────

test('isBuyerSignal returns true for buyer', fn () => expect((new Post(['ai_signal' => 'buyer']))->isBuyerSignal())->toBeTrue());

test('isBuyerSignal returns false for non buyer', function () {
    foreach (['seller', 'noise', 'unclassified'] as $signal) {
        expect((new Post(['ai_signal' => $signal]))->isBuyerSignal())
            ->toBeFalse("Expected false for signal '{$signal}'");
    }
});

// ── isClassified ──────────────────────────────────────────────────────────────

test('isClassified returns false for unclassified', fn () => expect((new Post(['ai_signal' => 'unclassified']))->isClassified())->toBeFalse());

test('isClassified returns true for any known signal', function () {
    foreach (['buyer', 'seller', 'noise'] as $signal) {
        expect((new Post(['ai_signal' => $signal]))->isClassified())
            ->toBeTrue("Expected true for signal '{$signal}'");
    }
});

// ── sourceUrl ─────────────────────────────────────────────────────────────────

test('sourceUrl returns stored url when present', fn () => expect((new Post(['source' => 'facebook', 'source_url' => 'https://facebook.com/permalink/12345']))->sourceUrl())
    ->toBe('https://facebook.com/permalink/12345')
);

test('sourceUrl returns null when no url stored', fn () => expect((new Post(['source' => 'facebook', 'source_id' => 'facebook_abc123', 'source_url' => null]))->sourceUrl())
    ->toBeNull()
);
