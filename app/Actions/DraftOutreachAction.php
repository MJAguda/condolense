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

        $contactKey = Lead::contactKeyFor($post);

        $lead = Lead::updateOrCreate(
            ['user_id' => $agent?->id, 'contact_key' => $contactKey],
            [
                'source' => $post->source,
                'author_name' => $post->author_name,
                'drafted_message' => $message,
                'drafted_at' => now(),
                'status' => 'new',
            ],
        );

        if ($post->lead_id !== $lead->id) {
            $post->update(['lead_id' => $lead->id]);
        }

        return $lead;
    }
}
