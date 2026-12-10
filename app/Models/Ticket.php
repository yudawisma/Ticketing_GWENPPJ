<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class Ticket extends Model
{
    protected $fillable = [
        'kode', 'pelapor_id', 'petugas_id', 'category_id', 'tipe',
        'judul', 'deskripsi', 'lokasi', 'prioritas', 'status', 'selesai_at',
        'telegram_photo_file_id', 'telegram_team_message_id',
    ];

    protected $casts = [
        'selesai_at' => 'datetime',
        'prioritas' => TicketPriority::class,
        'status' => TicketStatus::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket) {
            if ($ticket->kode) {
                return;
            }

            $urut = static::whereDate('created_at', today())->count() + 1;
            $ticket->kode = 'TKT-' . now()->format('ymd') . '-' . str_pad($urut, 3, '0', STR_PAD_LEFT);
        });
    }

    public function moveTo(TicketStatus $target, ?User $agent = null): void
    {
        $current = $this->status instanceof TicketStatus
            ? $this->status
            : TicketStatus::from((string) $this->status);

        if (! $current->canTransitionTo($target)) {
            throw new InvalidArgumentException("Status {$current->value} tidak dapat dipindah ke {$target->value}");
        }

        $this->status = $target;

        if ($target === TicketStatus::DIPROSES) {
            $this->petugas_id = $agent?->id;
        }

        if ($target === TicketStatus::SELESAI) {
            $this->selesai_at = Carbon::now();
        }

        $this->save();
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
