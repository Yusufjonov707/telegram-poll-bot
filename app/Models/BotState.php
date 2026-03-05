<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotState extends Model
{
    protected $fillable = [
        'telegram_user_id',
        'state',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    // ─── Get state for a user ─────────────────────────────────────────────────
    public static function getFor(string $userId): ?self
    {
        return self::where('telegram_user_id', $userId)->first();
    }

    // ─── Set state for a user ─────────────────────────────────────────────────
    public static function setState(string $userId, string $state, array $data = []): void
    {
        self::updateOrCreate(
            ['telegram_user_id' => $userId],
            ['state' => $state, 'data' => $data]
        );
    }

    // ─── Clear state for a user ───────────────────────────────────────────────
    public static function clearFor(string $userId): void
    {
        self::where('telegram_user_id', $userId)->delete();
    }
}