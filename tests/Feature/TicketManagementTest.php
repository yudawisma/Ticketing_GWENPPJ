<?php

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;

function makeTicketForManagementTest(array $overrides = []): Ticket
{
    $reporter = User::factory()->create(['role' => 'staff']);
    $category = Category::create(['nama' => 'Printer', 'sla_jam' => 24]);

    return Ticket::create(array_merge([
        'pelapor_id' => $reporter->id,
        'category_id' => $category->id,
        'tipe' => 'kendala',
        'judul' => 'Printer bermasalah',
        'deskripsi' => 'Tidak bisa mencetak',
        'prioritas' => 'normal',
        'status' => 'baru',
    ], $overrides));
}

it('allows IT support to transition a ticket and records the agent', function () {
    $agent = User::factory()->create(['role' => 'it_support']);
    $ticket = makeTicketForManagementTest();

    $this->actingAs($agent)
        ->patch(route('tickets.status.update', $ticket), ['status' => 'diproses'])
        ->assertRedirect();

    expect($ticket->fresh()->status)->toBe(TicketStatus::DIPROSES)
        ->and($ticket->fresh()->petugas_id)->toBe($agent->id);
});

it('prevents staff from changing ticket status', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $ticket = makeTicketForManagementTest();

    $this->actingAs($staff)
        ->patch(route('tickets.status.update', $ticket), ['status' => 'diproses'])
        ->assertForbidden();

    expect($ticket->fresh()->status)->toBe(TicketStatus::BARU);
});

it('rejects invalid ticket status transitions from the web', function () {
    $agent = User::factory()->create(['role' => 'it_support']);
    $ticket = makeTicketForManagementTest(['status' => 'selesai']);

    $this->actingAs($agent)
        ->patch(route('tickets.status.update', $ticket), ['status' => 'diproses'])
        ->assertSessionHasErrors('status');

    expect($ticket->fresh()->status)->toBe(TicketStatus::SELESAI);
});