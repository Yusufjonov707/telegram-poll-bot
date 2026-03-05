<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// ── Telegram Webhook (no CSRF) ─────────────────────────────────────────────
Route::post('/webhook/telegram', [TelegramWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// ── Auth ───────────────────────────────────────────────────────────────────
Route::get('/login', [AuthController::class, 'loginPage'])->name('login');
Route::get('/auth/telegram/callback', [AuthController::class, 'telegramCallback'])->name('auth.telegram');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ── Admin Panel (requires login) ───────────────────────────────────────────
Route::middleware(['auth:admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/contest/{contest}', [DashboardController::class, 'contest'])->name('contest');
    Route::post('/contest/{contest}/end', [DashboardController::class, 'endContest'])->name('contest.end');

    // Live leaderboard API
    Route::get('/api/contest/{contest}/leaderboard', [DashboardController::class, 'leaderboard'])->name('api.leaderboard');
});