<?php

namespace App\Http\Controllers;

use App\Models\BotState;
use App\Models\Channel;
use App\Models\Contest;
use App\Models\Participant;
use App\Models\UserLanguage;
use App\Services\ContestService;
use App\Services\LangService;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function __construct(
        private TelegramService $telegram,
        private ContestService  $contest
    ) {}

    // ─── Entry point: all Telegram updates come here ──────────────────────────
    public function handle(Request $request)
    {
        $update = $request->all();
        Log::info('Telegram update', $update);

        // Bot added/removed as admin in a channel
        if (isset($update['my_chat_member'])) {
            $this->handleBotAdded($update['my_chat_member']);
        }

        // Private message from user to bot
        elseif (isset($update['message']) && ($update['message']['chat']['type'] ?? '') === 'private') {
            $this->handlePrivateMessage($update['message']);
        }

        // Button click (join or vote — happens in channel)
        elseif (isset($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
        }

        return response()->json(['ok' => true]);
    }

    // =========================================================================
    // BOT ADDED TO CHANNEL AS ADMIN
    // =========================================================================
    private function handleBotAdded(array $chatMember): void
    {
        $chat      = $chatMember['chat'];
        $newStatus = $chatMember['new_chat_member']['status'] ?? '';
        $from      = $chatMember['from'];

        // Only care about being made admin in a channel
        if ($newStatus !== 'administrator' || $chat['type'] !== 'channel') return;

        $ownerId = (string) $from['id'];

        // Save/update channel record
        Channel::updateOrCreate(
            ['channel_id' => (string) $chat['id']],
            [
                'channel_username'  => $chat['username'] ?? null,
                'title'             => $chat['title'],
                'owner_telegram_id' => $ownerId,
                'owner_username'    => $from['username'] ?? null,
            ]
        );

        // Notify the owner privately
        $message = LangService::get('bot_added_to_channel', $ownerId, [
            'channel' => $chat['title'],
        ]);

        $this->telegram->sendPrivateMessage($ownerId, $message);
    }

    // =========================================================================
    // PRIVATE MESSAGES (all commands happen here)
    // =========================================================================
    private function handlePrivateMessage(array $message): void
    {
        $userId = (string) $message['from']['id'];
        $text   = trim($message['text'] ?? '');
        $state  = BotState::getFor($userId);

        // ── /start ────────────────────────────────────────────────────────────
        if ($text === '/start') {
            BotState::clearFor($userId);
            $this->telegram->sendMessage(
                $userId,
                LangService::get('welcome', $userId),
                LangService::languageKeyboard()
            );
            return;
        }

        // ── /cancel — cancel any ongoing action ───────────────────────────────
        if ($text === '/cancel') {
            BotState::clearFor($userId);
            $this->telegram->sendMessage($userId, LangService::get('cancelled', $userId));
            return;
        }

        // ── /newcontest ───────────────────────────────────────────────────────
        if ($text === '/newcontest') {
            $channels = Channel::where('owner_telegram_id', $userId)->get();

            if ($channels->isEmpty()) {
                $this->telegram->sendMessage($userId, LangService::get('no_channels', $userId));
                return;
            }

            // If user has only one channel, skip channel selection
            if ($channels->count() === 1) {
                $channel = $channels->first();

                if ($channel->activeContest()) {
                    $this->telegram->sendMessage(
                        $userId,
                        LangService::get('active_contest_exists', $userId, ['channel' => $channel->title])
                    );
                    return;
                }

                BotState::setState($userId, 'awaiting_title', ['channel_id' => $channel->id]);
                $this->telegram->sendMessage($userId, LangService::get('ask_title', $userId));
                return;
            }

            // Multiple channels — ask which one
            BotState::setState($userId, 'awaiting_channel_select_new');
            $keyboard = $this->contest->buildChannelsKeyboard($userId, 'select_channel');
            $this->telegram->sendMessage($userId, LangService::get('select_channel', $userId), $keyboard);
            return;
        }

        // ── /endcontest ───────────────────────────────────────────────────────
        if ($text === '/endcontest') {
            $channels = Channel::where('owner_telegram_id', $userId)
                ->get()
                ->filter(fn($ch) => $ch->activeContest());

            if ($channels->isEmpty()) {
                $this->telegram->sendMessage($userId, LangService::get('no_active_contest', $userId));
                return;
            }

            if ($channels->count() === 1) {
                $channel       = $channels->first();
                $activeContest = $channel->activeContest();
                $this->finishContest($activeContest, $userId);
                return;
            }

            // Multiple active contests — ask which channel
            BotState::setState($userId, 'awaiting_channel_select_end');
            $buttons = $channels->map(fn($ch) => [[
                'text'          => $ch->title,
                'callback_data' => "end_channel:{$ch->id}",
            ]])->values()->all();

            $this->telegram->sendMessage(
                $userId,
                LangService::get('select_channel_end', $userId),
                ['inline_keyboard' => $buttons]
            );
            return;
        }

        // ── Conversation state: handle step-by-step input ─────────────────────
        if ($state) {
            $this->handleState($userId, $text, $state);
            return;
        }

        // ── Unknown command ───────────────────────────────────────────────────
        // Just silently ignore or send a hint
        $lang = UserLanguage::getFor($userId);
        $hint = match($lang) {
            'ru' => "Используйте:\n/newcontest — создать конкурс\n/endcontest — завершить конкурс",
            'en' => "Use:\n/newcontest — create a contest\n/endcontest — end a contest",
            default => "Foydalaning:\n/newcontest — konkurs yaratish\n/endcontest — konkursni tugatish",
        };
        $this->telegram->sendMessage($userId, $hint);
    }

    // ─── Step-by-step conversation state handler ──────────────────────────────
    private function handleState(string $userId, string $text, BotState $state): void
    {
        switch ($state->state) {

            // User entered the contest title
            case 'awaiting_title':
                BotState::setState($userId, 'awaiting_description', [
                    'channel_id' => $state->data['channel_id'],
                    'title'      => $text,
                ]);
                $this->telegram->sendMessage($userId, LangService::get('ask_description', $userId));
                break;

            // User entered the description — create contest!
            case 'awaiting_description':
                $channel = Channel::find($state->data['channel_id']);
                BotState::clearFor($userId);

                if (!$channel) {
                    $this->telegram->sendMessage($userId, '❌ Kanal topilmadi.');
                    return;
                }

                $contestModel = Contest::create([
                    'channel_id'  => $channel->id,
                    'title'       => $state->data['title'],
                    'description' => $text,
                    'status'      => 'active',
                ]);

                $this->contest->postContest($contestModel);

                $this->telegram->sendMessage(
                    $userId,
                    LangService::get('contest_created', $userId, ['channel' => $channel->title])
                );
                break;
        }
    }

    // =========================================================================
    // CALLBACK QUERY (button clicks — from channel post)
    // =========================================================================
    private function handleCallbackQuery(array $callbackQuery): void
    {
        $data    = $callbackQuery['data'] ?? '';
        $user    = $callbackQuery['from'];
        $queryId = $callbackQuery['id'];
        $userId  = (string) $user['id'];

        [$action, $id] = array_pad(explode(':', $data, 2), 2, '');

        switch ($action) {

            // ── Language selection ─────────────────────────────────────────────
            case 'lang':
                if (!in_array($id, ['uz', 'ru', 'en'])) break;
                UserLanguage::setFor($userId, $id);
                $this->telegram->answerCallbackQuery($queryId);
                $this->telegram->sendMessage($userId, LangService::get('language_set', $userId));
                break;

            // ── Channel selected for new contest ──────────────────────────────
            case 'select_channel':
                $channel = Channel::find($id);
                BotState::clearFor($userId);

                if (!$channel || $channel->owner_telegram_id !== $userId) {
                    $this->telegram->answerCallbackQuery($queryId, '❌ Kanal topilmadi.', true);
                    break;
                }

                if ($channel->activeContest()) {
                    $this->telegram->answerCallbackQuery($queryId);
                    $this->telegram->sendMessage(
                        $userId,
                        LangService::get('active_contest_exists', $userId, ['channel' => $channel->title])
                    );
                    break;
                }

                $this->telegram->answerCallbackQuery($queryId);
                BotState::setState($userId, 'awaiting_title', ['channel_id' => $channel->id]);
                $this->telegram->sendMessage($userId, LangService::get('ask_title', $userId));
                break;

            // ── Channel selected for ending contest ───────────────────────────
            case 'end_channel':
                $channel = Channel::find($id);
                BotState::clearFor($userId);

                if (!$channel || $channel->owner_telegram_id !== $userId) {
                    $this->telegram->answerCallbackQuery($queryId, '❌ Kanal topilmadi.', true);
                    break;
                }

                $activeContest = $channel->activeContest();
                if (!$activeContest) {
                    $this->telegram->answerCallbackQuery($queryId, LangService::get('no_active_contest', $userId), true);
                    break;
                }

                $this->telegram->answerCallbackQuery($queryId);
                $this->finishContest($activeContest, $userId);
                break;

            // ── Join contest (from channel post) ──────────────────────────────
            case 'join':
                $contest = Contest::find($id);
                if (!$contest) {
                    $this->telegram->answerCallbackQuery($queryId, '❌ Konkurs topilmadi.', true);
                    break;
                }
                $message = $this->contest->handleJoin($contest, $user);
                $this->telegram->answerCallbackQuery($queryId, $message, true);
                break;

            // ── Vote for participant (from channel post) ───────────────────────
            case 'vote':
                $participant = Participant::find($id);
                if (!$participant) {
                    $this->telegram->answerCallbackQuery($queryId, '❌ Ishtirokchi topilmadi.', true);
                    break;
                }
                $message = $this->contest->handleVote($participant->contest, $participant, $user);
                $this->telegram->answerCallbackQuery($queryId, $message, true);
                break;

            default:
                $this->telegram->answerCallbackQuery($queryId);
        }
    }

    // ─── End contest and send top 3 to owner ──────────────────────────────────
    private function finishContest(Contest $contest, string $ownerId): void
    {
        $winners  = $this->contest->endContest($contest);
        $channel  = $contest->channel;

        if (empty($winners)) {
            $this->telegram->sendMessage(
                $ownerId,
                "🏁 <b>{$contest->title}</b> konkursi tugadi.\n\n" .
                LangService::get('no_participants', $ownerId)
            );
            return;
        }

        $medals      = ['🥇', '🥈', '🥉'];
        $winnerLines = [];
        foreach ($winners as $i => $winner) {
            $medal         = $medals[$i] ?? ($i + 1) . '.';
            $name          = $winner->getDisplayName();
            $votes         = $winner->vote_count;
            $winnerLines[] = "{$medal} {$name} — {$votes} ovoz";
        }

        $winnersText = implode("\n", $winnerLines);

        $this->telegram->sendMessage(
            $ownerId,
            LangService::get('contest_ended', $ownerId, [
                'channel' => $channel->title,
                'winners' => $winnersText,
            ])
        );
    }
}