<?php

namespace App\Actions;

use App\Models\Lead;
use App\Models\Post;
use App\Services\GroqService;

class ClassifyPostAction
{
    public function __construct(private GroqService $groq) {}

    /** @var array<string, string> */
    private const LOCATION_ALIASES = [
        'mandaluyong city' => 'Mandaluyong',
        'qc' => 'Quezon City',
        'quezon' => 'Quezon City',
        'bgc' => 'BGC',
        'fort bonifacio' => 'BGC',
        'bonifacio global city' => 'BGC',
        'makati cbd' => 'Makati',
        'ayala' => 'Makati',
        'ayala avenue' => 'Makati',
        'paranaque' => 'Parañaque',
        'parañaque city' => 'Parañaque',
        'taguig city' => 'Taguig',
        'fort taguig' => 'Taguig',
        'pasig city' => 'Pasig',
        'ortigas center' => 'Ortigas',
        'ortigas ave' => 'Ortigas',
        'cebu' => 'Cebu City',
        'cebu province' => 'Cebu City',
    ];

    /** @var string[] */
    private const CANONICAL_LOCATIONS = [
        'Caloocan', 'Las Piñas', 'Makati', 'Malabon', 'Mandaluyong', 'Manila',
        'Marikina', 'Muntinlupa', 'Navotas', 'Parañaque', 'Pasay', 'Pasig',
        'Quezon City', 'San Juan', 'Taguig', 'Valenzuela',
        'BGC', 'Ortigas', 'Eastwood', 'Alabang', 'Novaliches',
        'Cebu City', 'Lapu-Lapu City', 'Mandaue City', 'Talisay City',
    ];

    public function execute(Post $post): Post
    {
        $result = $this->groq->classify($post->content);

        $post->update([
            'ai_signal' => $result['signal'] ?? 'unclassified',
            'ai_budget_min' => $result['budget_min'] ?? null,
            'ai_budget_max' => $result['budget_max'] ?? null,
            'ai_locations' => $this->normalizeLocations($result['locations'] ?? []),
            'ai_unit_type' => $result['unit_type'] ?? null,
            'ai_urgency' => $result['urgency'] ?? null,
            'ai_score' => $result['score'] ?? 0,
            'ai_profile' => $result['profile'] ?? null,
            'ai_classified_at' => now(),
        ]);

        $post->refresh();

        if ($post->ai_signal === 'buyer' && $post->user_id) {
            $lead = Lead::firstOrCreate(
                ['user_id' => $post->user_id, 'contact_key' => Lead::contactKeyFor($post)],
                ['source' => $post->source, 'author_name' => $post->author_name, 'status' => 'new'],
            );

            if ($post->lead_id !== $lead->id) {
                $post->update(['lead_id' => $lead->id]);
            }
        }

        return $post->fresh();
    }

    /** @param string[] $locations */
    private function normalizeLocations(array $locations): array
    {
        $canonicalLower = array_combine(
            array_map('strtolower', self::CANONICAL_LOCATIONS),
            self::CANONICAL_LOCATIONS,
        );

        return collect($locations)
            ->map(function (string $loc) use ($canonicalLower): ?string {
                $lower = strtolower(trim($loc));

                if (isset(self::LOCATION_ALIASES[$lower])) {
                    return self::LOCATION_ALIASES[$lower];
                }

                return $canonicalLower[$lower] ?? null;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
