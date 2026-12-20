<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotifier
{
    public static function isConfigured(): bool
    {
        return self::token() !== '' && self::chatId() !== '';
    }

    public static function token(): string
    {
        return trim((string) config('services.telegram.token', ''));
    }

    public static function chatId(): string
    {
        return trim((string) config('services.telegram.chat_id', ''));
    }

    public static function enabled(): bool
    {
        return (bool) config('services.telegram.enabled', true) && self::isConfigured();
    }

    /**
     * Kirim notifikasi ke chat Telegram. Gagal kirim tidak mengganggu alur utama.
     */
    public static function send(string $text, string $buttonLabel = '', string $buttonUrl = ''): bool
    {
        if (! self::enabled()) {
            return false;
        }

        $payload = [
            'chat_id' => self::chatId(),
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if ($buttonLabel !== '' && $buttonUrl !== '') {
            $payload['reply_markup'] = json_encode([
                'inline_keyboard' => [[['text' => $buttonLabel, 'url' => $buttonUrl]]],
            ]);
        }

        try {
            $res = Http::timeout(4)->retry(1, 250)->asForm()
                ->post('https://api.telegram.org/bot'.self::token().'/sendMessage', $payload);
            if (! $res->successful()) {
                Log::warning('Telegram notifier gagal: HTTP '.$res->status().' '.$res->body());
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            Log::warning('Telegram notifier error: '.$e->getMessage());
            return false;
        }
    }

    public static function test(string $chatIdOverride = ''): array
    {
        $token = self::token();
        $chat = $chatIdOverride !== '' ? $chatIdOverride : self::chatId();
        if ($token === '' || $chat === '') {
            return ['ok' => false, 'message' => 'Token/chat ID belum diisi. Isi TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID di .env (atau pass --chat).'];
        }
        try {
            $res = Http::timeout(5)->asForm()->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                'chat_id' => $chat,
                'text' => "✅ <b>Pintar Tani</b>\nNotifikasi Telegram aktif. Siap mengirim peringatan batch pengeringan.",
                'parse_mode' => 'HTML',
            ]);
            if (! $res->successful()) {
                return ['ok' => false, 'message' => 'Gagal: HTTP '.$res->status().' '.$res->body()];
            }
            return ['ok' => true, 'message' => 'Terkirim ke chat '.$chat.'.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Error: '.$e->getMessage()];
        }
    }

    /**
     * Ambil chat_id terbaru dari getUpdates (user cukup kirim /start ke bot).
     */
    public static function recentChats(int $limit = 5): array
    {
        $token = self::token();
        if ($token === '') {
            return [];
        }
        try {
            $res = Http::timeout(5)->get('https://api.telegram.org/bot'.$token.'/getUpdates', ['limit' => $limit]);
            if (! $res->successful()) return [];
            $chats = [];
            foreach (($res->json('result') ?? []) as $u) {
                $c = $u['message']['chat'] ?? ($u['callback_query']['message']['chat'] ?? null);
                if (! $c) continue;
                $id = (string) ($c['id'] ?? '');
                if ($id === '') continue;
                $chats[$id] = [
                    'id' => $id,
                    'name' => trim(($c['first_name'] ?? '').' '.($c['last_name'] ?? '')) ?: ($c['username'] ?? '-'),
                    'type' => $c['type'] ?? '-',
                ];
            }
            return array_values($chats);
        } catch (\Throwable $e) {
            return [];
        }
    }
}
