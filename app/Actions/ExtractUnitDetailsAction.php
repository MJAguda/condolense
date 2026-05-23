<?php

namespace App\Actions;

use App\Services\GroqService;

class ExtractUnitDetailsAction
{
    public function __construct(private GroqService $groq) {}

    /**
     * @return array{unit_type: string|null, floor_area: float|null, floor_number: int|null, building: string|null, unit_number: string|null, total_contract_price: float|null, payment_scheme: string|null, monthly_amortization: float|null, downpayment: float|null, downpayment_terms: string|null}
     */
    public function execute(string $rawText): array
    {
        return $this->groq->extractUnit($rawText);
    }
}
