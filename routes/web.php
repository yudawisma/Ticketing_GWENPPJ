<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketTransitionController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->middleware('telegram.secret')
    ->name('telegram.webhook');

Route::inertia('/', 'landing', [
    'telegramBotUsername' => config('services.telegram.bot_username'),
])->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');

    Route::middleware('role:admin,it_support')->patch('tickets/{ticket}/status', TicketTransitionController::class)
        ->name('tickets.status.update');

    Route::middleware('role:staff')->group(function () {
        Route::get('tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
    });
});

require __DIR__.'/settings.php';