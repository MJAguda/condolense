<?php

use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadInboxController;
use App\Http\Controllers\SubmitPostController;
use App\Models\Post;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

Route::get('/leads', LeadInboxController::class)->name('leads');

Route::get('/submit', fn () => view('submit'))->name('submit');
Route::post('/submit', SubmitPostController::class)->name('submit.store');

Route::post('/leads/{post}/draft', [LeadController::class, 'draft'])->name('leads.draft');
Route::patch('/leads/{lead}/status', [LeadController::class, 'status'])->name('leads.status');

Route::get('/api/leads/unread-count', fn () => response()->json([
    'count' => Post::where('ai_signal', 'buyer')->whereNull('read_at')->count(),
]))->name('leads.unread-count');

Route::get('/api/leads/{post}/read', function (Post $post) {
    $post->update(['read_at' => now()]);

    return response()->json([
        'count' => Post::where('ai_signal', 'buyer')->whereNull('read_at')->count(),
    ]);
})->name('leads.read');
