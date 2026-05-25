<?php

namespace App\Actions;

use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use App\Services\GroqService;

class DraftOutreachAction
{
    public function __construct(private GroqService $groq) {}

    public function execute(Post $post, ?User $agent = null): Lead
    {
        $message = $this->groq->draftOutreach(
            postContent: $post->content,
            aiProfile: $post->ai_profile ?? '',
            outreachSample: $agent?->outreach_sample ?? '',
        );

        return Lead::updateOrCreate(
            ['post_id' => $post->id],
            ['drafted_message' => $message, 'status' => 'new', 'user_id' => $agent?->id],
        );
    }
}
