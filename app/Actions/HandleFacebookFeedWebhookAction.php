<?php

namespace App\Actions;

use App\Models\FacebookPage;
use App\Models\Post;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class HandleFacebookFeedWebhookAction
{
    public function __construct(private ClassifyPostAction $classify) {}

    public function handle(array $entry): void
    {
        $pageId = $entry['id'];

        $facebookPage = FacebookPage::where('page_id', $pageId)->first();

        if (! $facebookPage) {
            return;
        }

        foreach ($entry['changes'] ?? [] as $change) {
            if ($change['field'] !== 'feed') {
                continue;
            }

            $value = $change['value'];

            if ($value['item'] !== 'comment') {
                continue;
            }

            $senderId = $value['from']['id'] ?? null;
            $content = trim($value['message'] ?? '');

            if ($senderId === $pageId) {
                continue;
            }

            if (strlen($content) < 30) {
                continue;
            }

            $sourceId = "facebook_comment_{$value['comment_id']}";

            if (Post::where('source_id', $sourceId)->where('user_id', $facebookPage->user_id)->exists()) {
                continue;
            }

            $postId = $value['post_id'] ?? null;
            $sourceUrl = $postId
                ? 'https://www.facebook.com/'.$pageId.'/posts/'.explode('_', $postId, 2)[1]
                : null;

            $post = Post::create([
                'user_id' => $facebookPage->user_id,
                'source' => 'facebook',
                'source_id' => $sourceId,
                'facebook_sender_id' => $senderId,
                'page_name' => $facebookPage->page_name,
                'author_name' => $value['from']['name'] ?? 'Facebook User',
                'content' => $content,
                'posted_at' => Carbon::createFromTimestamp($value['created_time']),
                'source_url' => $sourceUrl,
            ]);

            try {
                $this->classify->execute($post);
            } catch (\Throwable $e) {
                Log::warning('FacebookFeedWebhook: classification failed', [
                    'source_id' => $sourceId,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
