<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Ticket::with([
            'category:id,nama',
            'pelapor:id,name,role,outlet',
        ]);

        if ($request->user()->role === 'staff') {
            $query->where('pelapor_id', $request->user()->id);
        }

        $statusValue = $request->query('status');
        $status = is_string($statusValue) ? TicketStatus::tryFrom($statusValue) : null;

        $query->when($status, fn (Builder $builder) => $builder->where('status', $status->value));

        $tickets = $query
            ->latest()
            ->paginate(10, [
                'id', 'kode', 'judul', 'deskripsi', 'lokasi', 'status',
                'telegram_photo_file_id', 'pelapor_id', 'category_id', 'created_at',
            ])
            ->withQueryString();

        return Inertia::render('tickets/index', [
            'tickets' => $tickets,
            'filters' => [
                'status' => $status?->value ?? '',
            ],
            'canManage' => in_array($request->user()->role, ['admin', 'it_support'], true),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tickets/create', [
            'categories' => Category::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        Ticket::create($request->validated() + ['pelapor_id' => $request->user()->id]);

        return redirect()->route('tickets.index');
    }
}