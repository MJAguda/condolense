<?php

namespace App\Models;

use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'contact_key',
        'source',
        'author_name',
        'status',
        'temperature',
        'drafted_message',
        'drafted_at',
        'read_at',
        'notes',
        'follow_up_at',
        'follow_up_note',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'drafted_at' => 'datetime',
            'follow_up_at' => 'datetime',
        ];
    }

    public static function contactKeyFor(Post $post): string
    {
        return $post->source.':'.$post->author_name;
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function latestPost(): HasOne
    {
        return $this->hasOne(Post::class)->ofMany('posted_at', 'max');
    }

    public function isContacted(): bool
    {
        return in_array($this->status, ['contacted', 'replied', 'qualified', 'converted']);
    }
}
