<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadInboxController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\WebhookController;
use App\Models\Lead;
use App\Models\Project;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('dashboard'))->name('dashboard')->middleware('auth');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/auth/facebook/login', [AuthController::class, 'facebookLoginRedirect'])->name('auth.facebook.login');
});

Route::get('/auth/facebook/login/callback', [AuthController::class, 'facebookLoginCallback'])->name('auth.facebook.login.callback');

Route::get('/privacy', fn () => view('privacy'))->name('privacy');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/leads', LeadInboxController::class)->name('leads');
    Route::get('/sales', fn () => view('sales'))->name('sales');
    Route::get('/campaigns', fn () => view('campaigns'))->name('campaigns');
    Route::get('/messenger', fn () => view('messenger'))->name('messenger');
    Route::post('/leads/{post}/draft', [LeadController::class, 'draft'])->name('leads.draft');
    Route::patch('/leads/{lead}/status', [LeadController::class, 'status'])->name('leads.status');

    Route::get('/profile', fn () => view('profile'))->name('profile');

    // Projects
    Route::get('/projects', fn () => view('projects'))->name('projects');
    Route::get('/projects/{project}', function (Project $project) {
        abort_if($project->user_id !== auth()->id(), 403);

        return view('project', compact('project'));
    })->name('projects.show');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    // Units
    Route::post('/projects/{project}/units', [UnitController::class, 'store'])->name('projects.units.store');
    Route::post('/projects/{project}/units/extract', [UnitController::class, 'extract'])->name('projects.units.extract');
    Route::patch('/projects/{project}/units/{unit}', [UnitController::class, 'update'])->name('projects.units.update');
    Route::delete('/projects/{project}/units/{unit}', [UnitController::class, 'destroy'])->name('projects.units.destroy');

    Route::get('/auth/facebook/redirect', [SocialAuthController::class, 'facebookRedirect'])->name('auth.facebook.redirect');
    Route::get('/auth/facebook/callback', [SocialAuthController::class, 'facebookCallback'])->name('auth.facebook.callback');
    Route::post('/auth/facebook/disconnect', [SocialAuthController::class, 'facebookDisconnect'])->name('auth.facebook.disconnect');

    Route::get('/auth/reddit/redirect', [SocialAuthController::class, 'redditRedirect'])->name('auth.reddit.redirect');
    Route::get('/auth/reddit/callback', [SocialAuthController::class, 'redditCallback'])->name('auth.reddit.callback');
    Route::post('/auth/reddit/disconnect', [SocialAuthController::class, 'redditDisconnect'])->name('auth.reddit.disconnect');

    Route::get('/auth/telegram/callback', [SocialAuthController::class, 'telegramCallback'])->name('auth.telegram.callback');
    Route::post('/auth/telegram/disconnect', [SocialAuthController::class, 'telegramDisconnect'])->name('auth.telegram.disconnect');

    Route::get('/api/leads/{lead}/read', function (Lead $lead) {
        abort_if($lead->user_id !== auth()->id(), 403);

        $lead->update(['read_at' => now()]);

        return response()->json([
            'count' => Lead::where('user_id', auth()->id())->whereNull('read_at')->count(),
        ]);
    })->name('leads.read');

    Route::get('/api/leads/unread-count', function () {
        return response()->json([
            'count' => Lead::where('user_id', auth()->id())->whereNull('read_at')->count(),
        ]);
    })->name('leads.unread-count');
});

// Facebook Messenger webhook — no auth, CSRF excluded in bootstrap/app.php
Route::get('/webhook/facebook', [WebhookController::class, 'verify'])->name('webhook.facebook.verify');
Route::post('/webhook/facebook', [WebhookController::class, 'receive'])->name('webhook.facebook.receive');
