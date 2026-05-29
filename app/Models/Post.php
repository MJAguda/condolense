<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'source',
        'source_id',
        'source_url',
        'facebook_sender_id',
        'author_name',
        'content',
        'posted_at',
        'ai_signal',
        'ai_budget_min',
        'ai_budget_max',
        'ai_locations',
        'ai_unit_type',
        'ai_urgency',
        'ai_score',
        'ai_profile',
        'ai_classified_at',
        'lead_id',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'ai_classified_at' => 'datetime',
            'ai_locations' => 'array',
            'ai_budget_min' => 'integer',
            'ai_budget_max' => 'integer',
            'ai_score' => 'integer',
            /** @deprecated read_at moved to Lead — remove after cleanup migration */
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function isClassified(): bool
    {
        return $this->ai_signal !== 'unclassified';
    }

    public function isBuyerSignal(): bool
    {
        return $this->ai_signal === 'buyer';
    }

    public function sourceUrl(): ?string
    {
        if ($this->source_url) {
            return $this->source_url;
        }

        // Fallback: reconstruct Telegram URL from source_id (telegram_{channel}_{id})
        if ($this->source === 'telegram' && $this->source_id) {
            $parts = explode('_', $this->source_id, 3);
            if (count($parts) === 3) {
                return "https://t.me/{$parts[1]}/{$parts[2]}";
            }
        }

        return null;
    }
}
