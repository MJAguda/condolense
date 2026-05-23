<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadInboxController;
use App\Http\Controllers\SocialAuthController;
use App\Models\Post;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/leads', LeadInboxController::class)->name('leads');
    Route::post('/leads/{post}/draft', [LeadController::class, 'draft'])->name('leads.draft');
    Route::patch('/leads/{lead}/status', [LeadController::class, 'status'])->name('leads.status');

    Route::get('/profile', fn () => view('profile'))->name('profile');

    Route::get('/auth/reddit/redirect', [SocialAuthController::class, 'redditRedirect'])->name('auth.reddit.redirect');
    Route::get('/auth/reddit/callback', [SocialAuthController::class, 'redditCallback'])->name('auth.reddit.callback');
    Route::post('/auth/reddit/disconnect', [SocialAuthController::class, 'redditDisconnect'])->name('auth.reddit.disconnect');

    Route::get('/auth/telegram/callback', [SocialAuthController::class, 'telegramCallback'])->name('auth.telegram.callback');
    Route::post('/auth/telegram/disconnect', [SocialAuthController::class, 'telegramDisconnect'])->name('auth.telegram.disconnect');

    Route::get('/api/leads/{post}/read', function (Post $post) {
        $post->update(['read_at' => now()]);

        return response()->json([
            'count' => Post::where('ai_signal', 'buyer')->whereNull('read_at')->count(),
        ]);
    })->name('leads.read');
});

Route::get('/api/leads/unread-count', fn () => response()->json([
    'count' => Post::where('ai_signal', 'buyer')->whereNull('read_at')->count(),
]))->name('leads.unread-count');
