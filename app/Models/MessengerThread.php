<?php

namespace App\Models;

use Database\Factories\MessengerThreadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessengerThread extends Model
{
    /** @use HasFactory<MessengerThreadFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'facebook_thread_id',
        'facebook_message_id',
        'sender_name',
        'sender_id',
        'message',
        'received_at',
        'read_at',
        'unit_id',
        'ai_reply',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
