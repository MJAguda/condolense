<?php

namespace App\Actions;

use App\Models\Lead;
use App\Models\Post;
use App\Services\GeminiService;

class DraftOutreachAction
{
    public function __construct(private GeminiService $gemini) {}

    public function execute(Post $post): Lead
    {
        $message = $this->gemini->draftOutreach(
            postContent: $post->content,
            aiProfile: $post->ai_profile ?? '',
        );

        return Lead::updateOrCreate(
            ['post_id' => $post->id],
            ['drafted_message' => $message, 'status' => 'new'],
        );
    }
}
