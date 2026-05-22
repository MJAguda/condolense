<?php

namespace App\Services;

use Anthropic\Client;

class AnthropicService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client(
            apiKey: config('services.anthropic.api_key') ?? '',
        );
    }

    public function classify(string $content): array
    {
        $response = $this->client->messages->create(
            maxTokens: 512,
            messages: [['role' => 'user', 'content' => $content]],
            model: 'claude-haiku-4-5-20251001',
            system: $this->classifySystemPrompt(),
        );

        $text = $response->content[0]->text ?? '{}';

        return json_decode($text, true) ?? [];
    }

    public function draftOutreach(string $postContent, string $aiProfile): string
    {
        $response = $this->client->messages->create(
            maxTokens: 1024,
            messages: [
                [
                    'role' => 'user',
                    'content' => "Post:\n{$postContent}\n\nBuyer profile:\n{$aiProfile}",
                ],
            ],
            model: 'claude-sonnet-4-6',
            system: $this->outreachSystemPrompt(),
        );

        return $response->content[0]->text ?? '';
    }

    private function classifySystemPrompt(): string
    {
        return <<<'PROMPT'
You are a real estate lead classifier for Metro Manila, Philippines.

Analyze the given social media post and return ONLY valid JSON with these fields:
- signal: "buyer" | "seller" | "noise" | "unclassified"
- budget_min: integer in PHP pesos or null
- budget_max: integer in PHP pesos or null
- locations: array of strings (Metro Manila areas mentioned)
- unit_type: "studio" | "1br" | "2br" | "3br" | "other" | null
- urgency: "high" | "medium" | "low" | null
- score: integer 0-100 (buyer lead quality score)
- profile: short paragraph summarizing the buyer's needs in English

Classify as "buyer" only if the person is actively looking to BUY or INVEST in a condo.
Score 80-100: clear intent + budget + location + urgency
Score 60-79: clear intent + some details
Score 40-59: possible buyer but vague
Score 0-39: noise, sellers, renters

Return ONLY the JSON object, no markdown, no explanation.
PROMPT;
    }

    private function outreachSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a professional real estate agent in Metro Manila, Philippines.

Draft a personalized outreach message to a potential condo buyer based on their social media post and buyer profile.

Guidelines:
- Write in a natural mix of Filipino/Taglish and English (as Metro Manila agents speak)
- Be warm, helpful, and not pushy
- Reference specific details from their post (location preference, budget, unit type)
- Keep it under 150 words
- End with a soft call-to-action (e.g., ask if they're free for a quick call)
- Do NOT use templates — make it feel genuinely personalized

Return only the message text, no subject line, no labels.
PROMPT;
    }
}
