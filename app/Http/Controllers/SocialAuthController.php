<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SocialAuthController extends Controller
{
    // ── Reddit OAuth ──────────────────────────────────────────────────────────

    public function redditRedirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('reddit_oauth_state', $state);

        $url = 'https://www.reddit.com/api/v1/authorize?'.http_build_query([
            'client_id' => config('services.reddit.client_id'),
            'response_type' => 'code',
            'state' => $state,
            'redirect_uri' => route('auth.reddit.callback'),
            'duration' => 'permanent',
            'scope' => 'identity privatemessages',
        ]);

        return redirect($url);
    }

    public function redditCallback(Request $request): RedirectResponse
    {
        if ($request->input('state') !== $request->session()->pull('reddit_oauth_state')) {
            return redirect()->route('profile')->with('error', 'Invalid OAuth state. Please try again.');
        }

        if ($request->has('error')) {
            return redirect()->route('profile')->with('error', 'Reddit authorization was denied.');
        }

        $tokenResponse = Http::withBasicAuth(
            config('services.reddit.client_id'),
            config('services.reddit.client_secret'),
        )
            ->withUserAgent('php:condolense:v1.0 (hackathon, contact: '.auth()->user()->email.')')
            ->asForm()
            ->post('https://www.reddit.com/api/v1/access_token', [
                'grant_type' => 'authorization_code',
                'code' => $request->input('code'),
                'redirect_uri' => route('auth.reddit.callback'),
            ]);

        if (! $tokenResponse->successful()) {
            return redirect()->route('profile')->with('error', 'Failed to obtain Reddit access token.');
        }

        $token = $tokenResponse->json();

        $meResponse = Http::withToken($token['access_token'])
            ->withUserAgent('php:condolense:v1.0')
            ->get('https://oauth.reddit.com/api/v1/me');

        if (! $meResponse->successful()) {
            return redirect()->route('profile')->with('error', 'Failed to fetch Reddit profile.');
        }

        auth()->user()->update([
            'reddit_username' => $meResponse->json('name'),
            'reddit_access_token' => $token['access_token'],
            'reddit_refresh_token' => $token['refresh_token'] ?? null,
            'reddit_token_expires_at' => now()->addSeconds((int) ($token['expires_in'] ?? 3600)),
        ]);

        return redirect()->route('profile')->with('success', 'Reddit account connected as u/'.$meResponse->json('name').'!');
    }

    public function redditDisconnect(): RedirectResponse
    {
        auth()->user()->update([
            'reddit_access_token' => null,
            'reddit_refresh_token' => null,
            'reddit_token_expires_at' => null,
        ]);

        return redirect()->route('profile')->with('success', 'Reddit account disconnected.');
    }

    // ── Telegram Login Widget ─────────────────────────────────────────────────

    public function telegramCallback(Request $request): RedirectResponse
    {
        $hash = $request->input('hash');
        $data = $request->except('hash');

        ksort($data);
        $checkString = implode("\n", array_map(
            fn ($k, $v) => "$k=$v",
            array_keys($data),
            $data
        ));

        $secretKey = hash('sha256', config('services.telegram.bot_token'), true);
        $computedHash = hash_hmac('sha256', $checkString, $secretKey);

        if (! hash_equals($computedHash, $hash)) {
            return redirect()->route('profile')->with('error', 'Telegram authentication failed. Invalid signature.');
        }

        if (abs(time() - (int) $request->input('auth_date')) > 86400) {
            return redirect()->route('profile')->with('error', 'Telegram authentication expired. Please try again.');
        }

        auth()->user()->update([
            'telegram_id' => $request->input('id'),
            'telegram_username' => $request->input('username') ?? auth()->user()->telegram_username,
        ]);

        $name = trim($request->input('first_name').' '.($request->input('last_name') ?? ''));

        return redirect()->route('profile')->with('success', "Telegram account connected as {$name}!");
    }

    public function telegramDisconnect(): RedirectResponse
    {
        auth()->user()->update([
            'telegram_id' => null,
        ]);

        return redirect()->route('profile')->with('success', 'Telegram account disconnected.');
    }
}
