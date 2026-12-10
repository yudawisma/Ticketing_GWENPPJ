<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $query = Ticket::query();

        if ($request->user()->role === 'staff') {
            $query->where('pelapor_id', $request->user()->id);
        }

        $tickets = $query->latest()->limit(8)->get([
            'id', 'kode', 'judul', 'status', 'prioritas', 'category_id', 'created_at',
        ]);

        return Inertia::render('dashboard', [
            'stats' => [
                'total' => (clone $query)->count(),
                'open' => (clone $query)->whereIn('status', ['baru', 'diproses'])->count(),
                'done' => (clone $query)->where('status', 'selesai')->count(),
            ],
            'tickets' => $tickets,
        ]);
    }
}
