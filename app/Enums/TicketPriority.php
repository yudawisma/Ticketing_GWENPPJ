<?php

namespace App\Enums;

enum TicketPriority: string
{
    case RENDAH = 'rendah';
    case NORMAL = 'normal';
    case TINGGI = 'tinggi';
    case MENDESAK = 'mendesak';
}
