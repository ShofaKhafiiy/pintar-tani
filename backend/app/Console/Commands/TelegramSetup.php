<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class TelegramSetup extends Command
{
    protected $signature = 'telegram:setup {token : Token bot dari @BotFather} {chat : Chat ID dari @userinfobot / telegram:chat-id}';
    protected $description = 'Simpan token & chat ID Telegram ke backend/.env';

    public function handle(): int
    {
        $token = trim((string) $this->argument('token'));
        $chat = trim((string) $this->argument('chat'));
        if ($token === '' || $chat === '') {
            $this->error('Token dan chat ID wajib diisi.');
            return self::FAILURE;
        }
        if (! str_contains($token, ':')) {
            $this->warn('Format token tidak lazim (expected 123456:ABC...). Lanjutkan?');
            if (! $this->confirm('Tetap simpan?', false)) return self::FAILURE;
        }

        $path = base_path('.env');
        if (! File::exists($path)) {
            $this->error('.env tidak ditemukan di '.$path);
            return self::FAILURE;
        }
        $env = File::get($path);
        $env = $this->setEnv($env, 'TELEGRAM_BOT_TOKEN', $token);
        $env = $this->setEnv($env, 'TELEGRAM_CHAT_ID', $chat);
        File::put($path, $env);
        $this->info('Tersimpan ke .env. Jalankan: php artisan config:clear && php artisan telegram:test');
        return self::SUCCESS;
    }

    private function setEnv(string $env, string $key, string $value): string
    {
        $line = $key.'='.$value;
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
        if (preg_match($pattern, $env)) {
            // Timpa semua kemunculan, lalu biarkan hanya satu baris aktif.
            $env = preg_replace_callback($pattern, fn () => $line, $env);
            $lines = explode("\n", $env);
            $seen = false;
            $lines = array_values(array_filter($lines, function ($l) use ($key, &$seen) {
                if (str_starts_with($l, $key.'=')) {
                    if ($seen) return false;
                    $seen = true;
                }
                return true;
            }));
            return implode("\n", $lines);
        }
        return rtrim($env, "\n")."\n".$line."\n";
    }
}
