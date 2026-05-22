<?php

namespace App\Actions;

use App\Models\Post;
use App\Services\GeminiService;

class ClassifyPostAction
{
    public function __construct(private GeminiService $gemini) {}

    public function execute(Post $post): Post
    {
        $result = $this->gemini->classify($post->content);

        $post->update([
            'ai_signal' => $result['signal'] ?? 'unclassified',
            'ai_budget_min' => $result['budget_min'] ?? null,
            'ai_budget_max' => $result['budget_max'] ?? null,
            'ai_locations' => $result['locations'] ?? [],
            'ai_unit_type' => $result['unit_type'] ?? null,
            'ai_urgency' => $result['urgency'] ?? null,
            'ai_score' => $result['score'] ?? 0,
            'ai_profile' => $result['profile'] ?? null,
            'ai_classified_at' => now(),
        ]);

        return $post->fresh();
    }
}
