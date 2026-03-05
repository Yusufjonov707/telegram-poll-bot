<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Contest;
use App\Models\Participant;
use App\Models\Vote;

class ContestService
{
    public function __construct(private TelegramService $telegram) {}

    // ─── Build leaderboard message text ──────────────────────────────────────
    public function buildLeaderboardText(Contest $contest): string
    {
        $lines   = [];
        $lines[] = "🏆 <b>{$contest->title}</b>";
        $lines[] = "";

        if ($contest->description) {
            $lines[] = $contest->description;
            $lines[] = "";
        }

        $lines[] = "✨ Konkursga qo'shilish uchun quyidagi tugmani bosing 👇";
        $lines[] = "";

        return implode("\n", $lines);
    }

    // ─── Build inline keyboard: each participant = vote button ───────────────
    public function buildKeyboard(Contest $contest): array
    {
        $buttons      = [];
        $participants = $contest->participants()->orderByDesc('vote_count')->get();

        foreach ($participants as $participant) {
            $name      = $participant->getDisplayName();
            $votes     = $participant->vote_count;
            $buttons[] = [[
                'text'          => "{$name} - [{$votes}]",
                'callback_data' => "vote:{$participant->id}",
            ]];
        }

        // Join button always at bottom
        $buttons[] = [[
            'text'          => "🏆 KONKURSGA QO'SHILISH +",
            'callback_data' => "join:{$contest->id}",
        ]];

        return ['inline_keyboard' => $buttons];
    }

    // ─── Post contest to channel ──────────────────────────────────────────────
    public function postContest(Contest $contest): void
    {
        $channel = $contest->channel;
        $text    = $this->buildLeaderboardText($contest);
        $markup  = $this->buildKeyboard($contest);
        $result  = $this->telegram->sendMessage($channel->channel_id, $text, $markup);

        if ($result) {
            $contest->update(['message_id' => $result['message_id']]);
        }
    }

    // ─── Edit the live leaderboard message in channel ─────────────────────────
    public function updateLeaderboard(Contest $contest): void
    {
        if (!$contest->message_id) return;

        $channel = $contest->channel;
        $text    = $this->buildLeaderboardText($contest);
        $markup  = $this->buildKeyboard($contest);

        $this->telegram->editMessage(
            $channel->channel_id,
            $contest->message_id,
            $text,
            $markup
        );
    }

    // ─── Handle "Join contest" button ─────────────────────────────────────────
    public function handleJoin(Contest $contest, array $user): string
    {
        $userId  = (string) $user['id'];
        $channel = $contest->channel;

        if (!$contest->isActive()) {
            return LangService::get('contest_over', $userId);
        }

        if (!$this->telegram->isChannelMember($channel->channel_id, $userId)) {
            $link = $channel->channel_username ? "@{$channel->channel_username}" : $channel->title;
            return LangService::get('not_member', $userId, ['channel' => $link]);
        }

        $exists = Participant::where('contest_id', $contest->id)
            ->where('telegram_user_id', $userId)
            ->exists();

        if ($exists) {
            return LangService::get('already_joined', $userId);
        }

        Participant::create([
            'contest_id'       => $contest->id,
            'telegram_user_id' => $userId,
            'username'         => $user['username'] ?? null,
            'first_name'       => $user['first_name'] ?? null,
            'vote_count'       => 0,
        ]);

        $this->updateLeaderboard($contest);

        return LangService::get('joined_success', $userId);
    }

    // ─── Handle vote button ───────────────────────────────────────────────────
    public function handleVote(Contest $contest, Participant $participant, array $user): string
    {
        $userId  = (string) $user['id'];
        $channel = $contest->channel;

        if (!$contest->isActive()) {
            return LangService::get('contest_over', $userId);
        }

        if (!$this->telegram->isChannelMember($channel->channel_id, $userId)) {
            $link = $channel->channel_username ? "@{$channel->channel_username}" : $channel->title;
            return LangService::get('not_member', $userId, ['channel' => $link]);
        }

        if ($participant->telegram_user_id === $userId) {
            return LangService::get('vote_self', $userId);
        }

        $alreadyVoted = Vote::where('contest_id', $contest->id)
            ->where('voter_telegram_id', $userId)
            ->exists();

        if ($alreadyVoted) {
            return LangService::get('already_voted', $userId);
        }

        Vote::create([
            'contest_id'        => $contest->id,
            'participant_id'    => $participant->id,
            'voter_telegram_id' => $userId,
        ]);

        $participant->increment('vote_count');
        $this->updateLeaderboard($contest);

        return LangService::get('vote_success', $userId, ['name' => $participant->getDisplayName()]);
    }

    // ─── End a contest and return top 3 ──────────────────────────────────────
    public function endContest(Contest $contest): array
    {
        $contest->update([
            'status'   => 'ended',
            'ended_at' => now(),
        ]);

        $this->updateLeaderboard($contest);

        return $contest->topThree()->all();
    }

    // ─── Build channels keyboard for a user ───────────────────────────────────
    public function buildChannelsKeyboard(string $ownerTelegramId, string $prefix = 'select_channel'): ?array
    {
        $channels = Channel::where('owner_telegram_id', $ownerTelegramId)->get();

        if ($channels->isEmpty()) return null;

        $buttons = $channels->map(fn($ch) => [[
            'text'          => $ch->title,
            'callback_data' => "{$prefix}:{$ch->id}",
        ]])->all();

        return ['inline_keyboard' => $buttons];
    }
}