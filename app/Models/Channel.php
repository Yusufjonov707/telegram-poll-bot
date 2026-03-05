<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    protected $fillable = [
        'channel_id',
        'channel_username',
        'title',
        'owner_telegram_id',
        'owner_username',
    ];

    public function contests(): HasMany
    {
        return $this->hasMany(Contest::class);
    }

    public function activeContest()
    {
        return $this->contests()->where('status', 'active')->latest()->first();
    }
}