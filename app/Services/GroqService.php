<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GroqService
{
    private string $apiKey;

    private string $baseUrl = 'https://api.groq.com/openai/v1';

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key') ?? '';
    }

    /**
     * Classify a social media post and extract buyer signal metadata.
     *
     * @return array{signal: string, budget_min: int|null, budget_max: int|null, locations: string[], unit_type: string|null, urgency: string|null, score: int, profile: string|null}
     */
    public function classify(string $content): array
    {
        $text = $this->chat(
            model: 'llama-3.3-70b-versatile',
            system: $this->classifySystemPrompt(),
            prompt: $content,
            temperature: 0.1,
            maxTokens: 512,
        );

        $text = preg_replace('/^```(?:json)?\s*/m', '', $text ?? '');
        $text = preg_replace('/^```\s*$/m', '', $text);

        return json_decode(trim($text), true) ?? [];
    }

    /**
     * Draft a personalized outreach message for a buyer lead.
     */
    public function draftOutreach(string $postContent, string $aiProfile, string $outreachSample = ''): string
    {
        $prompt = "Post:\n{$postContent}\n\nBuyer profile:\n{$aiProfile}";

        if ($outreachSample !== '') {
            $prompt .= "\n\nAgent's writing style sample (mirror this tone and language):\n{$outreachSample}";
        }

        return $this->chat(
            model: 'llama-3.3-70b-versatile',
            system: $this->outreachSystemPrompt(),
            prompt: $prompt,
            temperature: 0.7,
            maxTokens: 1024,
        ) ?? '';
    }

    private function chat(
        string $model,
        string $system,
        string $prompt,
        float $temperature = 0.4,
        int $maxTokens = 512,
    ): ?string {
        $response = Http::withToken($this->apiKey)
            ->timeout(30)
            ->post("{$this->baseUrl}/chat/completions", [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Groq API error: '.$response->body());
        }

        return $response->json('choices.0.message.content');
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
