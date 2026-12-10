<?php

namespace App\Enums;

enum TicketStatus: string
{
    case BARU = 'baru';
    case DIPROSES = 'diproses';
    case SELESAI = 'selesai';
    case DIBATALKAN = 'dibatalkan';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::BARU => in_array($target, [self::DIPROSES, self::DIBATALKAN], true),
            self::DIPROSES => in_array($target, [self::SELESAI, self::DIBATALKAN], true),
            self::SELESAI, self::DIBATALKAN => false,
        };
    }
}
