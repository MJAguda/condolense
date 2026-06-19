<?php

namespace App\Providers;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class E2EServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! $this->app->environment('e2e')) {
            return;
        }

        Http::fake([
            'https://api.groq.com/*' => function (Request $request) {
                return Http::response($this->groqResponse($request), 200);
            },
        ]);
    }

    private function groqResponse(Request $request): array
    {
        $system = collect($request->data()['messages'] ?? [])
            ->firstWhere('role', 'system')['content'] ?? '';

        $content = match (true) {
            str_contains($system, 'data extractor') => json_encode([
                'unit_type' => '2br',
                'floor_area' => 65.5,
                'floor_number' => 12,
                'building' => 'Tower A',
                'unit_number' => '12A',
                'total_contract_price' => 8500000,
                'payment_scheme' => '20% down, balance via bank financing',
                'monthly_amortization' => 35000,
                'downpayment' => 1700000,
                'downpayment_terms' => '24 months',
            ]),
            str_contains($system, 'lead classifier') => json_encode([
                'signal' => 'buyer',
                'budget_min' => 5000000,
                'budget_max' => 8000000,
                'locations' => ['BGC'],
                'unit_type' => '2br',
                'urgency' => 'medium',
                'score' => 82,
                'profile' => 'Buyer looking for a 2BR condo in BGC with a budget of 5M-8M PHP.',
            ]),
            default => 'Hi! I saw your post about looking for a condo. I have units that match your budget. Let me know if you\'d like more details! 😊',
        };

        return [
            'choices' => [
                ['message' => ['content' => $content]],
            ],
        ];
    }
}
