<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function categoryButtons(): array
    {
        $buttons = [];

        foreach (Category::query()->orderBy('nama')->get(['id', 'nama']) as $category) {
            $buttons[] = [[
                'text' => $category->nama,
                'callback_data' => 'cat:' . $category->id,
            ]];
        }

        $buttons[] = [['text' => '🚨 Darurat', 'callback_data' => 'emergency:1']];

        return $buttons;
    }

    public function begin(int $chatId, int|string $telegramId): void
    {
        Cache::forget("telegram.draft.{$telegramId}");
    }

    public function setCategory(int $chatId, int|string $telegramId, int $categoryId): void
    {
        Cache::put("telegram.draft.{$telegramId}", [
            'chat_id' => $chatId,
            'category_id' => $categoryId,
        ], now()->addHour());
    }

    public function draft(int|string $telegramId): ?array
    {
        $draft = Cache::get("telegram.draft.{$telegramId}");
        return is_array($draft) ? $draft : null;
    }

    public function clearDraft(int|string $telegramId): void
    {
        Cache::forget("telegram.draft.{$telegramId}");
    }

    public function createTicket(User $pelapor, int $categoryId, ?string $judul = null, ?string $deskripsi = null, ?string $lokasi = null, ?string $photoFileId = null, TicketPriority $priority = TicketPriority::NORMAL): Ticket
    {
        return DB::transaction(function () use ($pelapor, $categoryId, $judul, $deskripsi, $lokasi, $photoFileId, $priority) {
            $ticket = Ticket::create([
                'pelapor_id' => $pelapor->id,
                'category_id' => $categoryId,
                'tipe' => $priority === TicketPriority::MENDESAK ? 'darurat' : 'kendala',
                'judul' => $judul ?: 'Laporan melalui Telegram',
                'deskripsi' => $deskripsi ?: 'Tidak ada keterangan tambahan.',
                'lokasi' => $lokasi ?: $pelapor->outlet,
                'prioritas' => $priority->value,
                'status' => TicketStatus::BARU->value,
                'telegram_photo_file_id' => $photoFileId,
            ]);

            return $ticket->refresh();
        });
    }

    public function teamMessage(Ticket $ticket): string
    {
        $pelapor = $ticket->pelapor;
        $category = $ticket->category;

        return implode("\n", [
            "🚨 <b>Tiket {$ticket->kode}</b>",
            "Kategori: " . e($category?->nama ?? '-'),
            "Judul: " . e($ticket->judul),
            "Lokasi: " . e($ticket->lokasi ?: '-'),
            "Pelapor: " . e($pelapor?->name ?? '-'),
            "Prioritas: <b>" . strtoupper($ticket->prioritas instanceof TicketPriority ? $ticket->prioritas->value : (string) $ticket->prioritas) . '</b>',
            "Keterangan: " . e($ticket->deskripsi),
        ]);
    }

    public function teamButtons(Ticket $ticket): array
    {
        return [[
            ['text' => 'Ambil', 'callback_data' => 'take:' . $ticket->id],
            ['text' => 'Selesai', 'callback_data' => 'done:' . $ticket->id],
        ]];
    }
}
