<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contest extends Model
{
    protected $fillable = [
        'channel_id',
        'title',
        'description',
        'message_id',
        'status',
        'ended_at',
    ];

    protected $casts = [
        'ended_at' => 'datetime',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class)->orderByDesc('vote_count');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function topThree()
    {
        return $this->participants()->orderByDesc('vote_count')->limit(3)->get();
    }
}