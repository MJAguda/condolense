<?php

namespace App\Services;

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
            $postId = explode('_', $item['id'], 2)[1] ?? $item['id'];

            $posts[] = [
                'id' => $postId,
                'page' => $page,
                'content' => $message,
                'posted_at' => strtotime($item['created_time'] ?? 'now'),
                'url' => $item['permalink_url'] ?? "https://www.facebook.com/{$page}/posts/{$postId}",
            ];
        }

        return $posts;
    }
}
