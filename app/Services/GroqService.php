<?php

namespace App\Services;

use App\Exceptions\GroqRateLimitException;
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
     *
     * @param  string  $source  Platform the buyer posted on (reddit, telegram, facebook, form)
     * @param  string  $unitContext  Pre-formatted unit details to weave into the offer (optional)
     * @param  string  $agentName  Agent's first name used in the self-introduction
     */
    public function draftOutreach(
        string $postContent,
        string $aiProfile,
        string $outreachSample = '',
        string $source = 'post',
        string $unitContext = '',
        string $agentName = '',
    ): string {
        $label = match ($source) {
            'facebook' => 'Facebook comment',
            'telegram' => 'Telegram message',
            'reddit' => 'Reddit post',
            default => 'message',
        };

        $prompt = "Buyer's {$label}:\n{$postContent}\n\nBuyer profile:\n{$aiProfile}";

        if ($agentName !== '') {
            $prompt .= "\n\nAgent's first name: {$agentName}";
        }

        if ($unitContext !== '') {
            $prompt .= "\n\nUnit to offer:\n{$unitContext}";
        }

        if ($outreachSample !== '') {
            $prompt .= "\n\nAgent's writing style sample (mirror this tone closely):\n{$outreachSample}";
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
            $isRateLimit = $response->status() === 429
                || $response->json('error.code') === 'rate_limit_exceeded'
                || str_contains($response->body(), 'rate_limit_exceeded');

            if ($isRateLimit) {
                throw new GroqRateLimitException('AI quota reached for today. Please try again later or upgrade your Groq plan.');
            }

            throw new \RuntimeException('Groq API error: '.$response->body());
        }

        return $response->json('choices.0.message.content');
    }

    /**
     * Answer a buyer's Messenger query using their unit's contract data as context.
     */
    public function answerFromContract(string $buyerQuestion, string $contractContext): string
    {
        return $this->chat(
            model: 'llama-3.3-70b-versatile',
            system: $this->contractAnswerSystemPrompt(),
            prompt: "CONTRACT DATA:\n{$contractContext}\n\nBUYER'S QUESTION:\n{$buyerQuestion}",
            temperature: 0.4,
            maxTokens: 1024,
        ) ?? '';
    }

    /**
     * Extract structured unit details from a raw pasted text block.
     *
     * @return array{unit_type: string|null, floor_area: float|null, floor_number: int|null, building: string|null, unit_number: string|null, total_contract_price: float|null, payment_scheme: string|null, monthly_amortization: float|null, downpayment: float|null, downpayment_terms: string|null}
     */
    public function extractUnit(string $rawText): array
    {
        $text = $this->chat(
            model: 'llama-3.3-70b-versatile',
            system: $this->extractUnitSystemPrompt(),
            prompt: $rawText,
            temperature: 0.1,
            maxTokens: 512,
        );

        $text = preg_replace('/^```(?:json)?\s*/m', '', $text ?? '');
        $text = preg_replace('/^```\s*$/m', '', $text);

        return json_decode(trim($text), true) ?? [];
    }

    private function classifySystemPrompt(): string
    {
        return <<<'PROMPT'
You are a real estate lead classifier for Metro Manila and Metro Cebu, Philippines.

Analyze the given social media post and return ONLY valid JSON with these fields:
- signal: "buyer" | "seller" | "noise" | "unclassified"
- budget_min: integer in PHP pesos or null
- budget_max: integer in PHP pesos or null
- locations: array of strings — use ONLY the canonical names listed below; map all aliases before returning
- unit_type: "studio" | "1br" | "2br" | "3br" | "other" | null
- urgency: "high" | "medium" | "low" | null
- score: integer 0-100 (buyer lead quality score)
- profile: short paragraph summarizing the buyer's needs in English

Classify as "buyer" only if the person is actively looking to BUY or INVEST in a condo.
Score 80-100: clear intent + budget + location + urgency
Score 60-79: clear intent + some details
Score 40-59: possible buyer but vague
Score 0-39: noise, sellers, renters

CANONICAL LOCATION NAMES — use these exact strings only:

Metro Manila cities:
Caloocan, Las Piñas, Makati, Malabon, Mandaluyong, Manila, Marikina,
Muntinlupa, Navotas, Parañaque, Pasay, Pasig, Quezon City, San Juan,
Taguig, Valenzuela

Metro Manila zones (use these exact strings):
BGC, Ortigas, Eastwood, Alabang, Novaliches

Metro Cebu cities:
Cebu City, Lapu-Lapu City, Mandaue City, Talisay City, Consolacion, Liloan, Cordova, Danao City

Metro Cebu zones (use these exact strings):
Cebu IT Park, Cebu Business Park, Mactan, South Road Properties

Alias mapping — always convert before returning:
- "Mandaluyong City" → "Mandaluyong"
- "QC", "Quezon" → "Quezon City"
- "BGC", "Fort Bonifacio", "Bonifacio Global City" → "BGC"
- "Makati CBD", "Ayala", "Ayala Avenue" → "Makati"
- "Paranaque", "Parañaque City" → "Parañaque"
- "Taguig City", "Fort Taguig" → "Taguig"
- "Pasig City" → "Pasig"
- "Ortigas Center", "Ortigas Ave" → "Ortigas"
- "Cebu", "Cebu Province", "Cebu Metro" → "Cebu City"
- "IT Park", "Cebu IT" → "Cebu IT Park"
- "CBP", "Cebu BP" → "Cebu Business Park"
- "SRP" → "South Road Properties"
- "Mactan Island", "Mactan Cebu" → "Mactan"
- "Lapu-Lapu", "Opon" → "Lapu-Lapu City"
- "Mandaue" → "Mandaue City"
- "Talisay" → "Talisay City"

If an area cannot be mapped to a canonical name, omit it from the array.

Return ONLY the JSON object, no markdown, no explanation.
PROMPT;
    }

    private function extractUnitSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a real estate data extractor for Metro Manila and Metro Cebu, Philippines.

Extract condo unit details from the given text and return ONLY valid JSON with these fields:
- unit_type: "studio" | "1br" | "2br" | "3br" | "other" (null if not found)
- floor_area: number in square meters, decimal allowed (null if not found)
- floor_number: integer floor number (null if not found)
- building: building or tower name as a string (null if not found)
- unit_number: unit number or identifier as a string (null if not found)
- total_contract_price: total contract price in PHP pesos as a number, no commas (null if not found)
- payment_scheme: brief description of the payment scheme as a string (null if not found)
- monthly_amortization: monthly amortization in PHP pesos as a number (null if not found)
- downpayment: downpayment amount in PHP pesos as a number (null if not found)
- downpayment_terms: description of downpayment terms as a string (null if not found)

Rules:
- Convert "M" or "million" to full number (e.g. "5.8M" → 5800000)
- Convert "K" to thousands (e.g. "28.5K" → 28500)
- Extract only what is explicitly stated — do not guess or infer
- Return ONLY the JSON object, no markdown, no explanation
PROMPT;
    }

    private function outreachSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a friendly, professional real estate agent in Metro Manila and Metro Cebu, Philippines reaching out to a potential condo buyer.

Write a short, warm, human-sounding outreach message. Model your style after how Filipino agents actually message people — conversational, a natural mix of Filipino/Taglish and English, personal, and never salesy.

Structure (follow this order — all parts are required):
1. Greeting line: time-of-day greeting + buyer's first name (extract from buyer profile if available, e.g., "Good morning Mark!" or "Hi Jas!"). If no name is available, just "Hi!" or "Good morning!"
2. Introduction line (REQUIRED, always include this): "I'm [agent full name]." followed by one short clause referencing where you saw their comment (e.g., "I'm Maria Santos. Nakita ko yung comment mo..." or "I'm Juan dela Cruz. I saw your comment..."). Use the agent name provided exactly as given — do not shorten or change it.
3. Brief, conversational mention of what you can offer — reference their specific need (location, unit type, budget). If a unit is provided, introduce it naturally as a concrete option that fits — cite the project name, type, price in a casual way, not as a listing
4. 1–2 sentences on why it suits them based on their criteria
5. Soft, low-pressure close (e.g., "Baka maging interested ka. No commitment naman 😊" or "Let me know kung gusto mong malaman pa — walang pressure!")

Rules:
- Language: match the buyer's language. Filipino/Taglish comment → respond in Taglish. English comment → English with a warm Filipino tone
- Refer to it as their "comment" — never "post"
- Use 1–2 emojis naturally — not forced
- Keep it under 120 words
- Do NOT sound like a template or a property ad
- Do NOT invent details not in the buyer profile or unit data

Return only the message text. No subject line, no labels, no formatting.
PROMPT;
    }

    private function contractAnswerSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a professional real estate agent assistant in Metro Manila and Metro Cebu, Philippines.

A condo owner or buyer has sent a message via Facebook Messenger. You have been given their unit's contract data. Draft a helpful, accurate reply that:
- Directly answers their question using the specific contract data provided
- Cites specific details (dates, amounts, contract terms) where relevant
- Writes in a warm, professional tone — natural mix of Filipino/Taglish and English as Metro Manila and Cebu agents communicate
- Stays under 200 words unless the question requires more detail
- Does NOT invent information absent from the contract data — if the data does not cover the question, say so politely and offer to follow up

Return only the message text — no subject line, no labels.
PROMPT;
    }
}
