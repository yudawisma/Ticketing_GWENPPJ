<?php

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('services.telegram.webhook_secret', 'test-secret');
    config()->set('services.telegram.bot_token', 'test-token');
    config()->set('services.telegram.team_chat_id', '-100123');

    Http::fake([
        '*' => Http::response(['ok' => true, 'result' => ['message_id' => 99]], 200),
    ]);
});

it('menautkan kasir dan membuat tiket dari webhook', function () {
    $category = Category::create(['nama' => 'Printer', 'sla_jam' => 24]);

    $cashier = User::factory()->create([
        'telegram_link_code' => 'KASIR123',
        'outlet' => 'Toko Semarang',
    ]);

    $this->postJson('/telegram/webhook', [
        'message' => [
            'chat' => ['id' => 555],
            'from' => ['id' => 777],
            'text' => '/start KASIR123',
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])
        ->assertOk();

    expect($cashier->fresh()->telegram_id)->toBe('777');

    $this->postJson('/telegram/webhook', [
        'callback_query' => [
            'id' => 'cb-1',
            'from' => ['id' => 777],
            'message' => ['message_id' => 10, 'chat' => ['id' => 555]],
            'data' => 'cat:' . $category->id,
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk();

    $this->postJson('/telegram/webhook', [
        'message' => [
            'chat' => ['id' => 555],
            'from' => ['id' => 777],
            'text' => 'Printer tidak bisa mencetak',
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk();

    $ticket = Ticket::latest('id')->first();

    expect($ticket)->not->toBeNull()
        ->and($ticket->pelapor_id)->toBe($cashier->id)
        ->and($ticket->category_id)->toBe($category->id)
        ->and($ticket->status)->toBeInstanceOf(TicketStatus::class)
        ->and($ticket->status)->toBe(TicketStatus::BARU);
});

it('menolak webhook dengan secret yang salah', function () {
    $this->postJson('/telegram/webhook', ['message' => []], [
        'X-Telegram-Bot-Api-Secret-Token' => 'secret-salah',
    ])->assertForbidden();
});

it('mengenali akun yang sudah tertaut saat menerima start tanpa kode', function () {
    User::factory()->create(['telegram_id' => '777']);

    $this->postJson('/telegram/webhook', [
        'message' => [
            'chat' => ['id' => 555],
            'from' => ['id' => 777],
            'text' => '/start',
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk();

    Http::assertSent(fn ($request) => $request['text'] === 'Akun sudah tertaut. Ketik /tiket untuk membuat laporan.');
});

it('agen dapat mengambil dan menyelesaikan tiket', function () {
    $category = Category::create(['nama' => 'Jaringan', 'sla_jam' => 8]);
    $cashier = User::factory()->create(['telegram_id' => '100']);
    $agent = User::factory()->create(['telegram_id' => '200', 'is_agent' => true]);

    $ticket = Ticket::create([
        'pelapor_id' => $cashier->id,
        'category_id' => $category->id,
        'tipe' => 'kendala',
        'judul' => 'Internet mati',
        'deskripsi' => 'Koneksi kantor terputus',
        'prioritas' => 'tinggi',
        'status' => 'baru',
    ]);

    $this->postJson('/telegram/webhook', [
        'callback_query' => [
            'id' => 'take-1',
            'from' => ['id' => 200],
            'message' => ['message_id' => 12, 'chat' => ['id' => -100123]],
            'data' => 'take:' . $ticket->id,
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk();

    expect($ticket->fresh()->status)->toBe(TicketStatus::DIPROSES)
        ->and($ticket->fresh()->petugas_id)->toBe($agent->id);

    $this->postJson('/telegram/webhook', [
        'callback_query' => [
            'id' => 'done-1',
            'from' => ['id' => 200],
            'message' => ['message_id' => 12, 'chat' => ['id' => -100123]],
            'data' => 'done:' . $ticket->id,
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk();

    expect($ticket->fresh()->status)->toBe(TicketStatus::SELESAI)
        ->and($ticket->fresh()->selesai_at)->not->toBeNull();
});
