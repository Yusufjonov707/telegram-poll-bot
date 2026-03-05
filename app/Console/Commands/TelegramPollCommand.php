<?php

namespace App\Console\Commands;

use App\Http\Controllers\TelegramWebhookController;
use App\Services\ContestService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\ParameterBag;

class TelegramPollCommand extends Command
{
    protected $signature   = 'bot:poll';
    protected $description = 'Start Telegram bot polling (for local development)';

    private string $token;
    private int    $offset = 0;

    public function handle(): void
    {
        $this->token = config('telegram.bot_token');

        if (empty($this->token)) {
            $this->error('❌ TELEGRAM_BOT_TOKEN is not set in .env');
            return;
        }

        // Remove any existing webhook so polling works cleanly
        Http::post("https://api.telegram.org/bot{$this->token}/deleteWebhook");

        $this->info('✅ Bot polling started! Press Ctrl+C to stop.');
        $this->info('🤖 Listening for updates...');
        $this->newLine();

        $telegram   = new TelegramService();
        $controller = new TelegramWebhookController($telegram, new ContestService($telegram));

        while (true) {
            try {
                $updates = $this->getUpdates();

                foreach ($updates as $update) {
                    $this->offset = $update['update_id'] + 1;
                    $this->logUpdate($update);

                    // Build a fake Request object and pass to the same controller
                    $request = Request::create(
                        '/webhook/telegram',
                        'POST',
                        [],
                        [], [], [],
                        json_encode($update)
                    );
                    $request->headers->set('Content-Type', 'application/json');
                    $request->setJson(new ParameterBag($update));

                    $controller->handle($request);
                }
            } catch (\Exception $e) {
                $this->error('Error: ' . $e->getMessage());
                sleep(3);
            }

            sleep(1);
        }
    }

    private function getUpdates(): array
    {
        $response = Http::timeout(30)->get(
            "https://api.telegram.org/bot{$this->token}/getUpdates",
            [
                'offset'          => $this->offset,
                'timeout'         => 25,
                'allowed_updates' => json_encode([
                    'message',
                    'callback_query',
                    'channel_post',
                    'my_chat_member',
                ]),
            ]
        );

        return $response->successful() ? ($response->json('result') ?? []) : [];
    }

    private function logUpdate(array $update): void
    {
        if (isset($update['callback_query'])) {
            $user = $update['callback_query']['from']['username']
                ?? $update['callback_query']['from']['first_name']
                ?? 'unknown';
            $data = $update['callback_query']['data'] ?? '';
            $this->line("📲 <comment>Callback</comment> from <info>@{$user}</info>: {$data}");
            return;
        }

        if (isset($update['message'])) {
            $user = $update['message']['from']['username']
                ?? $update['message']['from']['first_name']
                ?? 'unknown';
            $text = $update['message']['text'] ?? '';
            $type = $update['message']['chat']['type'] ?? '';
            $this->line("💬 <comment>Message [{$type}]</comment> from <info>@{$user}</info>: {$text}");
            return;
        }

        if (isset($update['my_chat_member'])) {
            $chat   = $update['my_chat_member']['chat']['title'] ?? 'unknown';
            $status = $update['my_chat_member']['new_chat_member']['status'] ?? '';
            $this->line("🔔 <comment>Bot status</comment> in <info>{$chat}</info>: {$status}");
            return;
        }

        $this->line('📨 Update: ' . implode(', ', array_keys($update)));
    }
}