<?php

namespace App\Console\Commands;

use App\Services\TelegramNotifier;
use Illuminate\Console\Command;

class TelegramTest extends Command
{
    protected $signature = 'telegram:test {--chat= : Kirim ke chat ID tertentu (tanpa menyimpan ke .env)}';
    protected $description = 'Uji notifikasi Telegram gratis (Bot API)';

    public function handle(): int
    {
        if (! TelegramNotifier::isConfigured()) {
            $this->warn('Token/chat ID belum diisi. Isi TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID di backend/.env');
            $this->line('Lihat panduan: backend/TELEGRAM_SETUP.md');
            return self::FAILURE;
        }
        $result = TelegramNotifier::test((string) $this->option('chat'));
        if ($result['ok']) {
            $this->info($result['message']);
            return self::SUCCESS;
        }
        $this->error($result['message']);
        return self::FAILURE;
    }
}
