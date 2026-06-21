<?php

namespace App\Models;

use Database\Factories\FacebookPageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookPage extends Model
{
    /** @use HasFactory<FacebookPageFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'page_id', 'page_name', 'page_access_token'];

    protected $hidden = ['page_access_token'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
