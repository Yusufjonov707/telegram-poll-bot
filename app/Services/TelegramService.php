<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private string $token;
    private string $baseUrl;

    public function __construct()
    {
        $this->token   = config('telegram.bot_token');
        $this->baseUrl = "https://api.telegram.org/bot{$this->token}";
    }

    // ─── Check if user is member of a channel ────────────────────────────────
    public function isChannelMember(string $channelId, string $userId): bool
    {
        try {
            $response = Http::get("{$this->baseUrl}/getChatMember", [
                'chat_id' => $channelId,
                'user_id' => $userId,
            ]);

            $status = $response->json('result.status');

            return in_array($status, ['member', 'administrator', 'creator']);
        } catch (\Exception $e) {
            Log::error('isChannelMember error: ' . $e->getMessage());
            return false;
        }
    }

    // ─── Send a message to a chat/channel ────────────────────────────────────
    public function sendMessage(string $chatId, string $text, array $replyMarkup = []): ?array
    {
        $params = [
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ];

        if (!empty($replyMarkup)) {
            $params['reply_markup'] = json_encode($replyMarkup);
        }

        $response = Http::post("{$this->baseUrl}/sendMessage", $params);

        return $response->successful() ? $response->json('result') : null;
    }

    // ─── Edit existing message (for live leaderboard updates) ─────────────────
    public function editMessage(string $chatId, string $messageId, string $text, array $replyMarkup = []): bool
    {
        $params = [
            'chat_id'    => $chatId,
            'message_id' => $messageId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ];

        if (!empty($replyMarkup)) {
            $params['reply_markup'] = json_encode($replyMarkup);
        }

        $response = Http::post("{$this->baseUrl}/editMessageText", $params);

        return $response->successful();
    }

    // ─── Answer a callback query (dismiss loading spinner on button) ──────────
    public function answerCallbackQuery(string $callbackQueryId, string $text = '', bool $showAlert = false): void
    {
        Http::post("{$this->baseUrl}/answerCallbackQuery", [
            'callback_query_id' => $callbackQueryId,
            'text'              => $text,
            'show_alert'        => $showAlert,
        ]);
    }

    // ─── Send a private message to a user (DM) ───────────────────────────────
    public function sendPrivateMessage(string $userId, string $text): void
    {
        Http::post("{$this->baseUrl}/sendMessage", [
            'chat_id'    => $userId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ]);
    }
}