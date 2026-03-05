<?php

namespace App\Services;

use App\Models\UserLanguage;

class LangService
{
    private static array $strings = [

        // ── /start ────────────────────────────────────────────────────────────
        'welcome' => [
            'uz' => "👋 Salom! Men <b>Konkurs Botman</b>.\n\nMen sizga Telegram kanalingizda ovozli konkurslar o'tkazishga yordam beraman.\n\nIltimos, tilni tanlang:",
            'ru' => "👋 Привет! Я <b>Конкурс Бот</b>.\n\nЯ помогу вам проводить голосования в вашем Telegram канале.\n\nПожалуйста, выберите язык:",
            'en' => "👋 Hello! I'm <b>Contest Bot</b>.\n\nI help you run voting contests in your Telegram channel.\n\nPlease choose your language:",
        ],

        // ── Language selected ─────────────────────────────────────────────────
        'language_set' => [
            'uz' => "✅ Til o'zbekcha qilib o'rnatildi!\n\n📢 Endi botni kanalingizga <b>admin</b> sifatida qo'shing.\nShundan so'ng men sizga xabar beraman.",
            'ru' => "✅ Язык установлен на русский!\n\n📢 Теперь добавьте меня в ваш канал как <b>администратора</b>.\nПосле этого я вам напишу.",
            'en' => "✅ Language set to English!\n\n📢 Now add me to your channel as an <b>admin</b>.\nI'll message you once you've done that.",
        ],

        // ── Bot added to channel ───────────────────────────────────────────────
        'bot_added_to_channel' => [
            'uz' => "✅ Siz meni <b>{channel}</b> kanaliga admin sifatida qo'shdingiz!\n\nKonkurs yaratish uchun /newcontest buyrug'ini yuboring.",
            'ru' => "✅ Вы добавили меня в канал <b>{channel}</b> как администратора!\n\nЧтобы создать конкурс, отправьте /newcontest.",
            'en' => "✅ You added me to <b>{channel}</b> as admin!\n\nTo create a contest, send /newcontest.",
        ],

        // ── /newcontest steps ─────────────────────────────────────────────────
        'ask_title' => [
            'uz' => "📝 Konkurs nomini kiriting:",
            'ru' => "📝 Введите название конкурса:",
            'en' => "📝 Enter the contest title:",
        ],
        'ask_description' => [
            'uz' => "📄 Konkurs tavsifini kiriting:\n<i>(Shartlar, mukofotlar va boshqa ma'lumotlar)</i>",
            'ru' => "📄 Введите описание конкурса:\n<i>(Условия, призы и другая информация)</i>",
            'en' => "📄 Enter the contest description:\n<i>(Rules, prizes, and other details)</i>",
        ],
        'select_channel' => [
            'uz' => "📢 Qaysi kanalda konkurs o'tkazmoqchisiz?",
            'ru' => "📢 В каком канале хотите провести конкурс?",
            'en' => "📢 Which channel do you want to run the contest in?",
        ],
        'contest_created' => [
            'uz' => "🎉 Konkurs <b>{channel}</b> kanalida yaratildi!\n\nIshtirokchilar qo'shilishini kuting.",
            'ru' => "🎉 Конкурс создан в канале <b>{channel}</b>!\n\nОжидайте участников.",
            'en' => "🎉 Contest created in <b>{channel}</b>!\n\nWaiting for participants.",
        ],

        // ── Errors ────────────────────────────────────────────────────────────
        'active_contest_exists' => [
            'uz' => "❌ <b>{channel}</b> kanalida faol konkurs mavjud!\n\nAvval uni tugatish uchun /endcontest yuboring.",
            'ru' => "❌ В канале <b>{channel}</b> уже есть активный конкурс!\n\nСначала завершите его через /endcontest.",
            'en' => "❌ There's already an active contest in <b>{channel}</b>!\n\nEnd it first with /endcontest.",
        ],
        'no_channels' => [
            'uz' => "❌ Sizning hech qanday kanalingiz yo'q.\n\nAvval botni kanalingizga admin sifatida qo'shing.",
            'ru' => "❌ У вас нет каналов.\n\nСначала добавьте меня в ваш канал как администратора.",
            'en' => "❌ You have no channels.\n\nFirst add me to your channel as an admin.",
        ],
        'no_active_contest' => [
            'uz' => "❌ Faol konkurs topilmadi.",
            'ru' => "❌ Активный конкурс не найден.",
            'en' => "❌ No active contest found.",
        ],
        'cancelled' => [
            'uz' => "❌ Bekor qilindi.",
            'ru' => "❌ Отменено.",
            'en' => "❌ Cancelled.",
        ],

        // ── /endcontest ───────────────────────────────────────────────────────
        'contest_ended' => [
            'uz' => "🏁 Konkurs tugadi! <b>{channel}</b>\n\n🏆 <b>Top 3 G'oliblar:</b>\n{winners}",
            'ru' => "🏁 Конкурс завершён! <b>{channel}</b>\n\n🏆 <b>Топ 3 Победителя:</b>\n{winners}",
            'en' => "🏁 Contest ended! <b>{channel}</b>\n\n🏆 <b>Top 3 Winners:</b>\n{winners}",
        ],
        'no_participants' => [
            'uz' => "😔 Hech kim ishtirok etmadi.",
            'ru' => "😔 Никто не участвовал.",
            'en' => "😔 No participants.",
        ],

        // ── Voting messages ───────────────────────────────────────────────────
        'not_member' => [
            'uz' => "❗ Ovoz berish uchun avval {channel} kanaliga obuna bo'ling!",
            'ru' => "❗ Чтобы голосовать, сначала подпишитесь на канал {channel}!",
            'en' => "❗ To vote, first join the {channel} channel!",
        ],
        'already_voted' => [
            'uz' => "❌ Siz allaqachon ovoz berdingiz!",
            'ru' => "❌ Вы уже проголосовали!",
            'en' => "❌ You have already voted!",
        ],
        'vote_self' => [
            'uz' => "❌ O'zingizga ovoz bera olmaysiz!",
            'ru' => "❌ Нельзя голосовать за себя!",
            'en' => "❌ You can't vote for yourself!",
        ],
        'vote_success' => [
            'uz' => "✅ {name} uchun ovozingiz qabul qilindi!",
            'ru' => "✅ Ваш голос за {name} принят!",
            'en' => "✅ Your vote for {name} has been counted!",
        ],
        'already_joined' => [
            'uz' => "✅ Siz allaqachon konkursdasiz!",
            'ru' => "✅ Вы уже участвуете в конкурсе!",
            'en' => "✅ You're already in the contest!",
        ],
        'joined_success' => [
            'uz' => "🎉 Siz konkursga qo'shildingiz!\n\nDo'stlaringizni ovoz berishga taklif qiling.",
            'ru' => "🎉 Вы присоединились к конкурсу!\n\nПригласите друзей проголосовать за вас.",
            'en' => "🎉 You joined the contest!\n\nInvite friends to vote for you.",
        ],
        'contest_over' => [
            'uz' => "❌ Konkurs tugadi.",
            'ru' => "❌ Конкурс завершён.",
            'en' => "❌ Contest is over.",
        ],

        // ── Select channel to end ─────────────────────────────────────────────
        'select_channel_end' => [
            'uz' => "🏁 Qaysi kanaldagi konkursni tugatmoqchisiz?",
            'ru' => "🏁 В каком канале завершить конкурс?",
            'en' => "🏁 Which channel's contest do you want to end?",
        ],
    ];

    // ─── Get a string for a user by their language ────────────────────────────
    public static function get(string $key, string $userId, array $replace = []): string
    {
        $lang = UserLanguage::getFor($userId);
        $text = self::$strings[$key][$lang] ?? self::$strings[$key]['uz'] ?? $key;

        foreach ($replace as $search => $value) {
            $text = str_replace('{' . $search . '}', $value, $text);
        }

        return $text;
    }

    // ─── Language selection keyboard ──────────────────────────────────────────
    public static function languageKeyboard(): array
    {
        return [
            'inline_keyboard' => [[
                ['text' => '🇺🇿 O\'zbekcha', 'callback_data' => 'lang:uz'],
                ['text' => '🇷🇺 Русский',    'callback_data' => 'lang:ru'],
                ['text' => '🇬🇧 English',    'callback_data' => 'lang:en'],
            ]]
        ];
    }
}