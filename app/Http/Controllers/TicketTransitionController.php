<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class TicketTransitionController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, TicketNotifier $notifier): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
        ]);
        $target = TicketStatus::from($validated['status']);

        try {
            $updated = DB::transaction(function () use ($ticket, $target, $request) {
                $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

                // Dua agen menekan tombol hampir bersamaan: yang kedua ditolak dengan pesan jelas.
                if ($locked->status === $target) {
                    throw new \DomainException('Tiket ini sudah berstatus tersebut.');
                }

                $locked->moveTo($target, $request->user());

                return $locked;
            });
        } catch (Throwable $e) {
            report($e);

            // Tampil di frontend lewat onError -> errors.status
            return back()->withErrors(['status' => 'Status tiket sudah berubah atau tidak bisa diubah. Muat ulang halaman.']);
        }

        // Kabari pelapor lewat Telegram setelah perubahan tersimpan.
        $notifier->statusChanged($updated, $request->user());

        return back();
    }
}