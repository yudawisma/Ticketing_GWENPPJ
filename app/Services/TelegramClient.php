<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramClient
{
    public function sendMessage(int|string|null $chatId, string $text, array $extra = []): array
    {
        return $this->call('sendMessage', array_filter([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
            ...$extra,
        ], fn ($value) => $value !== null));
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): array
    {
        return $this->call('answerCallbackQuery', array_filter([
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
        ], fn ($value) => $value !== null));
    }

    public function editMessageReplyMarkup(int|string $chatId, int $messageId, array $replyMarkup): array
    {
        return $this->call('editMessageReplyMarkup', [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'reply_markup' => $replyMarkup,
        ]);
    }

    public function editMessageText(int|string $chatId, int $messageId, string $text): array
{
    $response = Http::timeout(10)->post(
        'https://api.telegram.org/bot' . config('services.telegram.token') . '/editMessageText',
        ['chat_id' => $chatId, 'message_id' => $messageId, 'text' => $text],
    );

    return $response->json() ?? [];
}

    private function call(string $method, array $payload): array
    {
        $token = (string) config('services.telegram.bot_token');

        if ($token === '') {
            Log::warning('Telegram bot token belum dikonfigurasi');
            return [];
        }

        try {
            $response = Http::timeout((int) config('services.telegram.timeout', 10))
                ->retry(2, 300, throw: false)
                ->post("https://api.telegram.org/bot{$token}/{$method}", $payload);

            if (! $response->successful() || ! $response->json('ok')) {
                Log::error('Telegram API gagal', [
                    'method' => $method,
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return [];
            }

            return (array) $response->json('result', []);
        } catch (Throwable $exception) {
            Log::error('Telegram API exception', [
                'method' => $method,
                'message' => $exception->getMessage(),
            ]);
            return [];
        }
    }
}
