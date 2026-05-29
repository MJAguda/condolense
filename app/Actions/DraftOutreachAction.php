<?php

namespace App\Actions;

use App\Models\Lead;
use App\Models\Post;
use App\Models\Unit;
use App\Models\User;
use App\Services\GroqService;

class DraftOutreachAction
{
    public function __construct(private GroqService $groq) {}

    public function execute(Post $post, ?User $agent = null, ?Unit $unit = null): Lead
    {
        $message = $this->groq->draftOutreach(
            postContent: $post->content,
            aiProfile: $post->ai_profile ?? '',
            outreachSample: $agent?->outreach_sample ?? '',
            source: $post->source,
            unitContext: $unit ? $this->formatUnit($unit) : '',
            agentName: $agent?->name ?? '',
        );

        $contactKey = Lead::contactKeyFor($post);

        $lead = Lead::updateOrCreate(
            ['user_id' => $agent?->id, 'contact_key' => $contactKey],
            [
                'source' => $post->source,
                'author_name' => $post->author_name,
                'drafted_message' => $message,
                'drafted_at' => now(),
                'status' => 'new',
            ],
        );

        if ($post->lead_id !== $lead->id) {
            $post->update(['lead_id' => $lead->id]);
        }

        return $lead;
    }

    private function formatUnit(Unit $unit): string
    {
        $unit->loadMissing('project');

        $lines = [
            "Type: {$unit->unitTypeLabel()}",
            "Project: {$unit->project->name}",
            "Location: {$unit->project->location}",
            'Price: ₱'.number_format($unit->total_contract_price),
        ];

        if ($unit->floor_area) {
            $lines[] = "Floor area: {$unit->floor_area} sqm";
        }

        if ($unit->monthly_amortization) {
            $lines[] = 'Monthly: ₱'.number_format($unit->monthly_amortization);
        }

        if ($unit->downpayment) {
            $lines[] = 'Downpayment: ₱'.number_format($unit->downpayment);
        }

        if ($unit->payment_scheme) {
            $lines[] = "Payment scheme: {$unit->payment_scheme}";
        }

        return implode("\n", $lines);
    }
}
