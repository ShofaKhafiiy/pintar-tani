<?php

namespace App\Console\Commands;

use App\Services\TelegramNotifier;
use Illuminate\Console\Command;

class TelegramChatId extends Command
{
    protected $signature = 'telegram:chat-id';
    protected $description = 'Tampilkan chat_id terakhir yang mengirim pesan ke bot (setelah kirim /start)';

    public function handle(): int
    {
        if (TelegramNotifier::token() === '') {
            $this->warn('Isi TELEGRAM_BOT_TOKEN dulu di backend/.env');
            return self::FAILURE;
        }
        $chats = TelegramNotifier::recentChats(10);
        if (empty($chats)) {
            $this->warn('Belum ada chat. Buka Telegram → cari bot Anda → kirim /start, lalu ulangi.');
            return self::FAILURE;
        }
        $rows = array_map(fn ($c) => [$c['id'], $c['name'], $c['type']], $chats);
        $this->table(['Chat ID', 'Nama', 'Tipe'], $rows);
        $this->info('Salin Chat ID ke: php artisan telegram:setup <token> <chat-id>');
        return self::SUCCESS;
    }
}
