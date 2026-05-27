<?php

namespace App\Actions;

use App\Models\Post;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class MatchLeadToUnitsAction
{
    /**
     * Find up to 3 available units owned by the agent that match the lead's AI-extracted criteria.
     *
     * @return Collection<int, Unit>
     */
    public function execute(Post $post, User $agent): Collection
    {
        if (! $post->isBuyerSignal()) {
            return Unit::newModelInstance()->newCollection();
        }

        return Unit::whereHas('project', fn ($q) => $q->where('user_id', $agent->id))
            ->where('status', 'available')
            ->when($post->ai_unit_type, fn ($q) => $q->where('unit_type', $post->ai_unit_type))
            ->when($post->ai_budget_max, fn ($q) => $q->where('total_contract_price', '<=', $post->ai_budget_max))
            ->when($post->ai_locations, function ($q) use ($post) {
                $q->whereHas('project', function ($q2) use ($post) {
                    $q2->where(function ($inner) use ($post) {
                        foreach ($post->ai_locations as $loc) {
                            $inner->orWhereRaw(
                                'INSTR(LOWER(location), LOWER(?)) > 0 OR INSTR(LOWER(?), LOWER(location)) > 0',
                                [strtolower($loc), strtolower($loc)],
                            );
                        }
                    });
                });
            })
            ->with('project')
            ->limit(3)
            ->get();
    }
}
