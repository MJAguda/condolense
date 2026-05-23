<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private string $userAgent = 'Mozilla/5.0 (compatible; CondoLense/1.0; +https://condolense.app)';

    /**
     * Scrape recent posts from a public Telegram channel via t.me/s/{channel}.
     * No credentials required — public channels only.
     *
     * @return array<int, array{id: string, channel: string, content: string, posted_at: int, url: string}>
     */
    public function getChannelPosts(string $channel): array
    {
        $response = Http::withUserAgent($this->userAgent)
            ->timeout(15)
            ->get("https://t.me/s/{$channel}");

        if (! $response->successful()) {
            Log::warning("Telegram: failed to fetch channel {$channel}", [
                'status' => $response->status(),
            ]);

            return [];
        }

        return $this->parseHtml($response->body(), $channel);
    }

    private function parseHtml(string $html, string $channel): array
    {
        $dom = new \DOMDocument;

        libxml_use_internal_errors(true);
        $dom->loadHTML($html, LIBXML_NOERROR);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $posts = [];

        $messageNodes = $xpath->query('//div[contains(@class,"tgme_widget_message_wrap")]');

        foreach ($messageNodes as $node) {
            $dataPost = $xpath->query('.//div[contains(@class,"tgme_widget_message")]/@data-post', $node)->item(0)?->nodeValue;
            if (! $dataPost) {
                continue;
            }

            $messageId = explode('/', $dataPost)[1] ?? null;
            if (! $messageId) {
                continue;
            }

            $textNode = $xpath->query('.//div[contains(@class,"tgme_widget_message_text")]', $node)->item(0);
            $content = $textNode ? trim($textNode->textContent) : '';

            if (empty($content)) {
                continue;
            }

            $datetime = $xpath->query('.//time/@datetime', $node)->item(0)?->nodeValue;
            $postedAt = $datetime ? strtotime($datetime) : time();

            $posts[] = [
                'id' => $messageId,
                'channel' => $channel,
                'content' => $content,
                'posted_at' => $postedAt,
                'url' => "https://t.me/{$channel}/{$messageId}",
            ];
        }

        return $posts;
    }
}
