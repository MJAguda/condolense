<?php

namespace App\Actions;

use App\Models\Lead;
use App\Models\Post;
use App\Services\AnthropicService;

class DraftOutreachAction
{
    public function __construct(private AnthropicService $anthropic) {}

    public function execute(Post $post): Lead
    {
        $message = $this->anthropic->draftOutreach(
            postContent: $post->content,
            aiProfile: $post->ai_profile ?? '',
        );

        return Lead::updateOrCreate(
            ['post_id' => $post->id],
            ['drafted_message' => $message, 'status' => 'new'],
        );
    }
}
