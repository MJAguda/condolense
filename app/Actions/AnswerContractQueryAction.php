<?php

namespace App\Actions;

use App\Models\MessengerThread;
use App\Models\Unit;
use App\Services\GroqService;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class AnswerContractQueryAction
{
    public function __construct(private GroqService $groq) {}

    public function execute(MessengerThread $thread, Unit $unit): string
    {
        $context = $this->buildContractContext($unit);

        $reply = $this->groq->answerFromContract(
            buyerQuestion: $thread->message,
            contractContext: $context,
        );

        $thread->update(['ai_reply' => $reply]);

        return $reply;
    }

    private function extractPdfText(Unit $unit): ?string
    {
        if (! $unit->contract_pdf_path) {
            return null;
        }

        $path = Storage::disk('public')->path($unit->contract_pdf_path);

        if (! file_exists($path)) {
            return null;
        }

        try {
            $text = (new Parser)->parseFile($path)->getText();

            return $text ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function buildContractContext(Unit $unit): string
    {
        $project = $unit->project;
        $lines = [];

        $pdfText = $this->extractPdfText($unit);
        if ($pdfText) {
            $lines[] = 'UPLOADED CONTRACT PDF (authoritative source — use this over structured data below):';
            $lines[] = $pdfText;
            $lines[] = '';
            $lines[] = '--- STRUCTURED DATA (use only if PDF does not cover the question) ---';
            $lines[] = '';
        }

        $lines[] = "PROJECT: {$project->name}";
        $lines[] = "Developer: {$project->developer}";
        $lines[] = "Location: {$project->location}";

        if ($project->address) {
            $lines[] = "Address: {$project->address}";
        }

        if ($project->description) {
            $lines[] = "Description: {$project->description}";
        }

        $lines[] = '';
        $lines[] = 'UNIT DETAILS:';
        $lines[] = "Type: {$unit->unitTypeLabel()}";
        $lines[] = "Floor Area: {$unit->floor_area} sqm";
        $lines[] = 'Status: '.ucfirst($unit->status);
        $lines[] = 'Total Contract Price: ₱'.number_format((float) $unit->total_contract_price, 2);

        if ($unit->floor_number) {
            $lines[] = "Floor: {$unit->floor_number}";
        }

        if ($unit->building) {
            $lines[] = "Building: {$unit->building}";
        }

        if ($unit->unit_number) {
            $lines[] = "Unit Number: {$unit->unit_number}";
        }

        if ($unit->payment_scheme) {
            $lines[] = "Payment Scheme: {$unit->payment_scheme}";
        }

        if ($unit->monthly_amortization) {
            $lines[] = 'Monthly Amortization: ₱'.number_format((float) $unit->monthly_amortization, 2);
        }

        if ($unit->downpayment) {
            $lines[] = 'Downpayment: ₱'.number_format((float) $unit->downpayment, 2);
        }

        if ($unit->downpayment_terms) {
            $lines[] = "DP Terms: {$unit->downpayment_terms}";
        }

        if ($unit->owner_name || $unit->contract_number) {
            $lines[] = '';
            $lines[] = 'CONTRACT / OWNER DETAILS:';

            if ($unit->owner_name) {
                $lines[] = "Owner: {$unit->owner_name}";
            }

            if ($unit->co_owner_name) {
                $lines[] = "Co-owner: {$unit->co_owner_name}";
            }

            if ($unit->owner_email) {
                $lines[] = "Owner Email: {$unit->owner_email}";
            }

            if ($unit->owner_phone) {
                $lines[] = "Owner Phone: {$unit->owner_phone}";
            }

            if ($unit->contract_number) {
                $lines[] = "Contract No.: {$unit->contract_number}";
            }

            if ($unit->contract_date) {
                $lines[] = 'Contract Date: '.$unit->contract_date->format('F j, Y');
            }

            if ($unit->turnover_date) {
                $lines[] = 'Turnover Date: '.$unit->turnover_date->format('F j, Y');
            }

            if ($unit->contract_notes) {
                $lines[] = "Special Clauses/Amendments: {$unit->contract_notes}";
            }
        }

        if ($project->contract_template) {
            $lines[] = '';
            $lines[] = 'STANDARD CONTRACT TEMPLATE:';
            $lines[] = $project->contract_template;
        }

        return implode("\n", $lines);
    }
}
