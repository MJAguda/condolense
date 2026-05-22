<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeminiService
{
    private string $apiKey;

    private string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key') ?? '';
    }

    /**
     * Classify a social media post and extract buyer signal metadata.
     *
     * @return array{signal: string, budget_min: int|null, budget_max: int|null, locations: string[], unit_type: string|null, urgency: string|null, score: int, profile: string|null}
     */
    public function classify(string $content): array
    {
        $text = $this->generate(
            model: 'gemini-2.0-flash-lite',
            system: $this->classifySystemPrompt(),
            prompt: $content,
            temperature: 0.1,
            maxTokens: 512,
        );

        // Strip markdown code fences if Gemini wraps JSON in ```json ... ```
        $text = preg_replace('/^```(?:json)?\s*/m', '', $text ?? '');
        $text = preg_replace('/^```\s*$/m', '', $text);

        return json_decode(trim($text), true) ?? [];
    }

    /**
     * Draft a personalized outreach message for a buyer lead.
     */
    public function draftOutreach(string $postContent, string $aiProfile): string
    {
        return $this->generate(
            model: 'gemini-2.0-flash-lite',
            system: $this->outreachSystemPrompt(),
            prompt: "Post:\n{$postContent}\n\nBuyer profile:\n{$aiProfile}",
            temperature: 0.7,
            maxTokens: 1024,
        ) ?? '';
    }

    private function generate(
        string $model,
        string $system,
        string $prompt,
        float $temperature = 0.4,
        int $maxTokens = 512,
    ): ?string {
        $response = Http::timeout(30)
            ->post("{$this->baseUrl}/{$model}:generateContent?key={$this->apiKey}", [
                'systemInstruction' => [
                    'parts' => [['text' => $system]],
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => [
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens,
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Gemini API error: '.$response->body());
        }

        return $response->json('candidates.0.content.parts.0.text');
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
