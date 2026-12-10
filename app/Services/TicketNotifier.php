<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Throwable;

// Letakkan di app/Services/TicketNotifier.php
// Satu-satunya tempat yang mengabari pelapor, dipakai oleh webhook Telegram DAN dashboard web.
// Kegagalan mengirim notifikasi hanya dicatat di log dan tidak pernah membatalkan perubahan status.
class TicketNotifier
{
    public function __construct(private readonly TelegramClient $telegram) {}

    /** Panggil sekali setelah tiket dibuat: kirim pesan pelacak ke pelapor. */
    public function created(Ticket $ticket): void
    {
        try {
            $ticket->loadMissing(['pelapor', 'category']);
            $chatId = $ticket->pelapor?->telegram_id;

            if (! $chatId) {
                return;
            }

            $result = $this->telegram->sendMessage($chatId, $this->trackerText($ticket));

            if (isset($result['message_id'])) {
                $ticket->update(['pelapor_message_id' => (int) $result['message_id']]);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Panggil setelah status berubah (dari grup Telegram maupun dari web). */
    public function statusChanged(Ticket $ticket, ?User $agent = null): void
    {
        try {
            $this->record($ticket, $agent);

            $ticket->refresh()->load(['pelapor', 'category', 'petugas']);
            $chatId = $ticket->pelapor?->telegram_id;

            if (! $chatId) {
                return;
            }
        } catch (Throwable $e) {
            report($e);

            return;
        }

        // 1) Pesan pendek lebih dulu. Inilah yang membunyikan notifikasi di HP pelapor.
        try {
            $alert = match ($ticket->status) {
                TicketStatus::DIPROSES => "🔧 Tiket {$ticket->kode} DIAMBIL oleh " . ($ticket->petugas?->name ?? 'tim IT') . ' Tunggu yakk',
                TicketStatus::SELESAI => "✅ Tiket {$ticket->kode} SELESAI. Selamat bekerja",
                TicketStatus::DIBATALKAN => "⛔ Tiket {$ticket->kode} DIBATALKAN.",
                default => null,
            };

            if ($alert) {
                $this->telegram->sendMessage($chatId, $alert);
            }
        } catch (Throwable $e) {
            report($e);
        }

        // 2) Lalu pesan pelacak diperbarui di tempat. Kalau gagal, notifikasi di atas sudah terkirim.
        try {
            if ($ticket->pelapor_message_id) {
                $this->telegram->editMessageText($chatId, $ticket->pelapor_message_id, $this->trackerText($ticket));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Catat waktu dan petugas, dibaca ulang oleh trackerText(). */
    private function record(Ticket $ticket, ?User $agent): void
    {
        if ($ticket->status === TicketStatus::DIPROSES) {
            $ticket->update([
                'diambil_at' => $ticket->diambil_at ?? now(),
                'petugas_id' => $agent?->id ?? $ticket->petugas_id,
            ]);
        } elseif ($ticket->status === TicketStatus::SELESAI) {
            $ticket->update([
                'diambil_at' => $ticket->diambil_at ?? now(),
                'selesai_at' => $ticket->selesai_at ?? now(),
                'petugas_id' => $ticket->petugas_id ?? $agent?->id,
            ]);
        }
    }

    public function trackerText(Ticket $ticket): string
    {
        $lines = [
            "🎫 {$ticket->kode} · " . ($ticket->category?->nama ?? '-'),
            '✅ Terkirim · ' . $ticket->created_at->format('H.i'),
        ];

        if ($ticket->status === TicketStatus::DIBATALKAN) {
            $lines[] = '⛔ Dibatalkan';

            return implode("\n", $lines);
        }

        if ($ticket->diambil_at) {
            $lines[] = '🔧 DDIAMBIL OLEH ' . ($ticket->petugas?->name ?? 'tim IT') . ' · ' . $ticket->diambil_at->format('H.i');
        } else {
            $lines[] = '⏳ MENUNGGU DIAMBIL TIM IT';
        }

        if ($ticket->selesai_at) {
            $lines[] = '✅ Selesai · ' . $ticket->selesai_at->format('H.i');
        } elseif ($ticket->diambil_at) {
            $lines[] = '🛠 Sedang dikerjakan';
        }

        return implode("\n", $lines);
    }
}