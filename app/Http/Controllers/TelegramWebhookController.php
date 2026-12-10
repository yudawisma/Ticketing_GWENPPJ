<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TelegramClient;
use App\Services\TicketNotifier;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly TicketService $tickets,
        private readonly TicketNotifier $notifier, // BARU
    ) {}

    public function __invoke(Request $request)
    {
        try {
            $payload = $request->all();

            if (isset($payload['callback_query'])) {
                $this->handleCallback($payload['callback_query']);
            } elseif (isset($payload['message'])) {
                $this->handleMessage($payload['message']);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return response()->json(['ok' => true]);
    }

    private function handleMessage(array $message): void
    {
        if (($message['chat']['type'] ?? 'private') !== 'private') {
            return;
        }

        $chatId = (int) ($message['chat']['id'] ?? 0);
        $telegramId = (string) ($message['from']['id'] ?? '');
        $text = trim((string) ($message['text'] ?? $message['caption'] ?? ''));

        if ($telegramId === '') {
            return;
        }

        $text = match ($text) {
            '📝 Lapor Masalah' => '/tiket',
            '📋 Status' => '/status',
            default => $text,
        };

        $command = str_starts_with($text, '/')
            ? strtolower((string) strtok($text, ' @'))
            : '';

        if ($command === '/start') {
            $this->handleStart($chatId, $telegramId, $text);
            return;
        }

        $user = User::where('telegram_id', $telegramId)->first();

        if (! $user) {
            $this->telegram->sendMessage($chatId, 'Akun belum ditautkan. Gunakan tautan yang diberikan admin: /start <kode>');
            return;
        }

        if ($command !== '') {
            $this->tickets->clearDraft($telegramId);
        }

        if (in_array($command, ['/tiket', '/ticket', '/menu'], true)) {
            $this->sendMenu($chatId);
            return;
        }

        if ($command === '/status') {
            $this->sendStatus($user, $chatId);
            return;
        }

        $draft = $this->tickets->draft($telegramId);

        if (! $draft || empty($draft['category_id'])) {
            $this->sendMenu($chatId);
            return;
        }

        $photoFileId = isset($message['photo'])
            ? (string) (($message['photo'][array_key_last($message['photo'])]['file_id'] ?? ''))
            : ($draft['photo_file_id'] ?? null);

        $description = $text !== '' && mb_strtolower($text) !== 'lewati'
            ? $text
            : ($draft['description'] ?? null);

        $this->finishDraft($user, $chatId, $telegramId, $draft, $description, $photoFileId);
    }

    private function handleStart(int $chatId, string $telegramId, string $text): void
    {
        $linkedUser = User::where('telegram_id', $telegramId)->first();
        if ($linkedUser) {
            $this->telegram->sendMessage($chatId, 'Akun sudah tertaut. Pakai tombol di bawah untuk melapor.', $this->mainKeyboard());
            return;
        }

        $parts = preg_split('/\s+/', $text);
        $code = $parts[1] ?? '';

        if ($code !== '') {
            $user = User::where('telegram_link_code', $code)->first();
            if ($user) {
                $user->update(['telegram_id' => $telegramId, 'telegram_link_code' => null]);
                $this->telegram->sendMessage($chatId, 'Akun berhasil ditautkan. Pakai tombol di bawah untuk melapor.', $this->mainKeyboard());
                return;
            }
        }

        $this->telegram->sendMessage($chatId, 'Gunakan tautan dengan kode undangan yang diberikan admin.');
    }

    private function handleCallback(array $callback): void
    {
        $data = (string) ($callback['data'] ?? '');
        $telegramId = (string) ($callback['from']['id'] ?? '');
        $chatId = (int) ($callback['message']['chat']['id'] ?? 0);
        $messageId = (int) ($callback['message']['message_id'] ?? 0);
        $callbackId = (string) ($callback['id'] ?? '');

        if ($data === '') {
            return;
        }

        if ($data === 'skip') {
            $user = User::where('telegram_id', $telegramId)->first();
            $draft = $this->tickets->draft($telegramId);

            if (! $user || ! $draft || empty($draft['category_id'])) {
                $this->telegram->answerCallbackQuery($callbackId, 'Laporan sudah terkirim');
                return;
            }

            $this->telegram->answerCallbackQuery($callbackId);
            $this->finishDraft($user, $chatId, $telegramId, $draft, null, null);
            return;
        }

        if (str_starts_with($data, 'cat:') || str_starts_with($data, 'emergency:')) {
            $user = User::where('telegram_id', $telegramId)->first();
            if (! $user) {
                $this->telegram->answerCallbackQuery($callbackId, 'Akun belum ditautkan');
                return;
            }

            $draft = [
                'chat_id' => $chatId,
                'category_id' => str_starts_with($data, 'emergency:')
                    ? (int) (Category::orderBy('id')->value('id') ?? 1)
                    : (int) substr($data, 4),
                'priority' => str_starts_with($data, 'emergency:')
                    ? TicketPriority::MENDESAK->value
                    : TicketPriority::NORMAL->value,
            ];
            Cache::put("telegram.draft.{$telegramId}", $draft, now()->addHour());

            if ($draft['priority'] === TicketPriority::MENDESAK->value) {
                $ticket = $this->tickets->createTicket($user, (int) $draft['category_id'], 'DARURAT', 'Darurat dilaporkan melalui Telegram.', $user->outlet, null, TicketPriority::MENDESAK);
                $this->tickets->clearDraft($telegramId);
                $this->sendTicketToTeam($ticket);
                $this->telegram->answerCallbackQuery($callbackId, 'Darurat dikirim');
                // UBAH: pesan pelacak + menu terpisah
                $this->notifier->created($ticket);
                $this->sendMenu($chatId, 'Ada masalah lain? Pilih di bawah:');
            } else {
                $this->telegram->answerCallbackQuery($callbackId);
                $this->telegram->sendMessage($chatId, 'Kirim foto atau ketik keterangan singkat. Kalau tidak perlu, tekan Lewati.', [
                    'reply_markup' => ['inline_keyboard' => [[['text' => '⏭ Lewati', 'callback_data' => 'skip']]]],
                ]);
            }
            return;
        }

        if (str_starts_with($data, 'take:') || str_starts_with($data, 'done:')) {
            $agent = User::where('telegram_id', $telegramId)->where('is_agent', true)->first();
            if (! $agent) {
                $this->telegram->answerCallbackQuery($callbackId, 'Anda bukan agen support');
                return;
            }

            $ticketId = (int) substr($data, strpos($data, ':') + 1);
            $target = str_starts_with($data, 'take:') ? TicketStatus::DIPROSES : TicketStatus::SELESAI;

            // UBAH: transaksi hanya mengubah data. Panggilan ke Telegram dilakukan setelah transaksi selesai.
            try {
                $ticket = DB::transaction(function () use ($ticketId, $agent, $target) {
                    $ticket = Ticket::whereKey($ticketId)->lockForUpdate()->firstOrFail();
                    $ticket->moveTo($target, $agent);

                    return $ticket;
                });
            } catch (Throwable $e) {
                report($e);
                $this->telegram->answerCallbackQuery($callbackId, 'Status tiket sudah berubah. Muat ulang.');
                return;
            }

            $this->telegram->editMessageReplyMarkup($chatId, $messageId, [
                'inline_keyboard' => $target === TicketStatus::SELESAI
                    ? []
                    : [[['text' => 'Selesai', 'callback_data' => 'done:' . $ticket->id]]],
            ]);

            // BARU: pelapor dikabari lewat pesan pelacak (sama dengan perubahan dari web)
            $this->notifier->statusChanged($ticket, $agent);

            $this->telegram->answerCallbackQuery(
                $callbackId,
                $target === TicketStatus::SELESAI ? '✅ Tiket selesai' : '🔧 Tiket diambil',
            );
        }
    }

    private function finishDraft(User $user, int $chatId, string $telegramId, array $draft, ?string $description, ?string $photoFileId): void
    {
        $ticket = $this->tickets->createTicket(
            $user,
            (int) $draft['category_id'],
            $draft['title'] ?? 'Laporan melalui Telegram',
            $description,
            $draft['location'] ?? $user->outlet,
            $photoFileId,
            TicketPriority::from((string) ($draft['priority'] ?? TicketPriority::NORMAL->value)),
        );

        $this->tickets->clearDraft($telegramId);
        $this->sendTicketToTeam($ticket);

        // UBAH: pesan pelacak (nanti di-edit otomatis), lalu menu di bawahnya.
        $this->notifier->created($ticket);
        $this->sendMenu($chatId, 'Ada masalah lain? Pilih di bawah:');
    }

    private function sendMenu(int $chatId, string $text = 'Pilih jenis masalah:'): void
    {
        $this->telegram->sendMessage($chatId, $text, [
            'reply_markup' => ['inline_keyboard' => $this->tickets->categoryButtons()],
        ]);
    }

    private function mainKeyboard(): array
    {
        return [
            'reply_markup' => [
                'keyboard' => [[['text' => '📝 Lapor Masalah'], ['text' => '📋 Status']]],
                'resize_keyboard' => true,
                'is_persistent' => true,
            ],
        ];
    }

    private function sendTicketToTeam(Ticket $ticket): void
    {
        $chatId = config('services.telegram.team_chat_id');
        $result = $this->telegram->sendMessage($chatId, app(TicketService::class)->teamMessage($ticket), [
            'reply_markup' => ['inline_keyboard' => app(TicketService::class)->teamButtons($ticket)],
        ]);

        if (isset($result['message_id'])) {
            $ticket->update(['telegram_team_message_id' => (int) $result['message_id']]);
        }
    }

    private function sendStatus(User $user, int $chatId): void
    {
        $tickets = Ticket::where('pelapor_id', $user->id)->latest()->limit(5)->get();

        if ($tickets->isEmpty()) {
            $this->telegram->sendMessage($chatId, 'Belum ada tiket yang dibuat.');
            return;
        }

        $lines = [];
        foreach ($tickets as $ticket) {
            $lines[] = "{$ticket->kode} — {$ticket->status->value} — {$ticket->judul}";
        }
        $this->telegram->sendMessage($chatId, "5 tiket terakhir:\n" . implode("\n", $lines));
    }
}