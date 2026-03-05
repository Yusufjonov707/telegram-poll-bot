<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserLanguage extends Model
{
    protected $fillable = [
        'telegram_user_id',
        'language',
    ];

    public static function getFor(string $userId): string
    {
        return self::where('telegram_user_id', $userId)->value('language') ?? 'uz';
    }

    public static function setFor(string $userId, string $lang): void
    {
        self::updateOrCreate(
            ['telegram_user_id' => $userId],
            ['language' => $lang]
        );
    }
}