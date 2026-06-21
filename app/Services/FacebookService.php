<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookService
{
    private const GRAPH_URL = 'https://graph.facebook.com/v20.0';

    /**
     * Exchange app credentials for an App Access Token.
     */
    public function getAppAccessToken(string $appId, string $appSecret): string
    {
        $response = Http::get('https://graph.facebook.com/oauth/access_token', [
            'client_id' => $appId,
            'client_secret' => $appSecret,
            'grant_type' => 'client_credentials',
        ]);

        if (! $response->successful()) {
            Log::warning('Facebook: failed to obtain App Access Token', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return '';
        }

        return $response->json('access_token', '');
    }

    /**
     * Fetch recent Messenger conversations from a Facebook Page inbox.
     *
     * @return array<int, array{thread_id: string, message_id: string, sender_name: string, sender_id: string, message: string, received_at: int}>
     */
    public function getPageConversations(string $pageId, string $pageAccessToken): array
    {
        $response = Http::timeout(30)
            ->get(self::GRAPH_URL."/{$pageId}/conversations", [
                'fields' => 'id,updated_time,messages{id,message,from,created_time}',
                'limit' => 25,
                'access_token' => $pageAccessToken,
            ]);

        if (! $response->successful()) {
            Log::warning("Facebook: failed to fetch Messenger conversations for page {$pageId}", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        }

        $results = [];

        foreach ($response->json('data', []) as $thread) {
            foreach ($thread['messages']['data'] ?? [] as $msg) {
                $senderId = $msg['from']['id'] ?? '';

                // Skip messages sent FROM the page itself
                if ($senderId === $pageId) {
                    continue;
                }

                $text = trim($msg['message'] ?? '');

                if (empty($text)) {
                    continue;
                }

                $results[] = [
                    'thread_id' => $thread['id'],
                    'message_id' => $msg['id'],
                    'sender_name' => $msg['from']['name'] ?? 'Unknown',
                    'sender_id' => $senderId,
                    'message' => $text,
                    'received_at' => strtotime($msg['created_time'] ?? 'now'),
                ];
            }
        }

        return $results;
    }

    /**
     * Send a Messenger reply from the Page to a client.
     */
    public function sendMessage(string $pageAccessToken, string $recipientId, string $text): bool
    {
        $response = Http::retry([100, 500], fn (\Throwable $e) => $e instanceof ConnectionException)
            ->timeout(15)
            ->connectTimeout(5)
            ->post(self::GRAPH_URL.'/me/messages', [
                'recipient' => ['id' => $recipientId],
                'message' => ['text' => $text],
                'access_token' => $pageAccessToken,
            ]);

        if (! $response->successful()) {
            Log::warning('Facebook: failed to send Messenger reply', [
                'recipient' => $recipientId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return $response->successful();
    }

    /**
     * Resolve a sender's display name from their Page-Scoped ID.
     * Webhook payloads don't include names, so we call the Graph API.
     */
    public function getSenderName(string $pageAccessToken, string $senderId): string
    {
        $response = Http::timeout(5)
            ->connectTimeout(3)
            ->get(self::GRAPH_URL."/{$senderId}", [
                'fields' => 'name',
                'access_token' => $pageAccessToken,
            ]);

        return $response->json('name', 'Facebook User');
    }

    /**
     * Fetch comments on a specific page post.
     *
     * @return array<int, array{id: string, author_name: string, content: string, posted_at: int}>
     */
    public function getPostComments(string $postId, string $pageAccessToken): array
    {
        $response = Http::timeout(15)
            ->connectTimeout(5)
            ->get(self::GRAPH_URL."/{$postId}/comments", [
                'fields' => 'id,message,from,created_time,permalink_url',
                'limit' => 50,
                'access_token' => $pageAccessToken,
            ]);

        if (! $response->successful()) {
            Log::warning("Facebook: failed to fetch comments for post {$postId}", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        }

        $comments = [];

        foreach ($response->json('data', []) as $item) {
            $message = trim($item['message'] ?? '');

            if (empty($message)) {
                continue;
            }

            $comments[] = [
                'id' => $item['id'],
                'author_id' => $item['from']['id'] ?? null,
                'author_name' => $item['from']['name'] ?? 'Facebook User',
                'content' => $message,
                'posted_at' => strtotime($item['created_time'] ?? 'now'),
                'permalink_url' => $item['permalink_url'] ?? null,
            ];
        }

        return $comments;
    }

    /**
     * Send a private Messenger DM to the person who left a specific comment.
     * Uses the Private Reply API (recipient.comment_id) — requires pages_messaging permission.
     *
     * Returns 0 on success, or the Facebook error code on failure.
     */
    public function sendPrivateReply(string $pageAccessToken, string $commentId, string $message): int
    {
        $response = Http::retry([100, 500], fn (\Throwable $e) => $e instanceof ConnectionException, throw: false)
            ->timeout(15)
            ->connectTimeout(5)
            ->post(self::GRAPH_URL.'/me/messages', [
                'recipient' => ['comment_id' => $commentId],
                'message' => ['text' => $message],
                'access_token' => $pageAccessToken,
            ]);

        if ($response->successful()) {
            return 0;
        }

        $errorCode = (int) ($response->json('error.code') ?? -1);

        Log::warning('Facebook: failed to send private reply', [
            'comment_id' => $commentId,
            'error_code' => $errorCode,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return $errorCode;
    }

    public function subscribePageToWebhook(string $pageAccessToken, string $pageId): bool
    {
        $response = Http::timeout(15)
            ->post(self::GRAPH_URL."/{$pageId}/subscribed_apps", [
                'subscribed_fields' => 'feed,messages',
                'access_token' => $pageAccessToken,
            ]);

        if (! $response->successful()) {
            Log::warning("Facebook: failed to subscribe page {$pageId} to feed webhook", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return $response->successful();
    }

    /**
     * Fetch recent posts from a public Facebook page via the Graph API.
     *
     * @return array<int, array{id: string, page: string, content: string, posted_at: int, url: string}>
     */
    public function getPagePosts(string $page, string $accessToken): array
    {
        $response = Http::get(self::GRAPH_URL."/{$page}/posts", [
            'fields' => 'id,message,created_time,permalink_url',
            'limit' => 25,
            'access_token' => $accessToken,
        ]);

        if (! $response->successful()) {
            Log::warning("Facebook: failed to fetch posts for page {$page}", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        }

        $posts = [];

        foreach ($response->json('data', []) as $item) {
            $message = trim($item['message'] ?? '');

            if (empty($message)) {
                continue;
            }

            // Graph API returns compound id: "{page_id}_{post_id}"
            // Keep the full compound ID for subsequent API calls (e.g. fetching comments).
            $compoundId = $item['id'];
            $barePostId = explode('_', $compoundId, 2)[1] ?? $compoundId;

            $posts[] = [
                'id' => $compoundId,
                'page' => $page,
                'content' => $message,
                'posted_at' => strtotime($item['created_time'] ?? 'now'),
                'url' => $item['permalink_url'] ?? "https://www.facebook.com/{$page}/posts/{$barePostId}",
            ];
        }

        return $posts;
    }
}
