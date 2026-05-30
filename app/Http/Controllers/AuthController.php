<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // ── Facebook Login ────────────────────────────────────────────────────────

    public function facebookLoginRedirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('facebook_login_state', $state);

        $url = 'https://www.facebook.com/v20.0/dialog/oauth?'.http_build_query([
            'client_id' => config('services.facebook.consumer_app_id'),
            'redirect_uri' => route('auth.facebook.login.callback'),
            'scope' => 'email,public_profile',
            'state' => $state,
            'response_type' => 'code',
        ]);

        return redirect($url);
    }

    public function facebookLoginCallback(Request $request): RedirectResponse
    {
        $callbackUrl = route('auth.facebook.login.callback');

        if ($request->input('state') !== $request->session()->pull('facebook_login_state')) {
            Log::error('Facebook login: state mismatch', [
                'callback_url' => $callbackUrl,
                'has_state_in_request' => $request->has('state'),
                'has_session_state' => $request->session()->has('facebook_login_state'),
                'facebook_error' => $request->input('error'),
                'facebook_error_description' => $request->input('error_description'),
            ]);

            return redirect()->route('login')->with('error', 'Invalid OAuth state. Please try again.');
        }

        if ($request->has('error')) {
            Log::error('Facebook login: authorization denied', [
                'error' => $request->input('error'),
                'error_description' => $request->input('error_description'),
                'callback_url' => $callbackUrl,
            ]);

            return redirect()->route('login')->with('error', 'Facebook authorization was denied: '.$request->input('error_description', $request->input('error')));
        }

        $tokenResponse = Http::get('https://graph.facebook.com/v20.0/oauth/access_token', [
            'client_id' => config('services.facebook.consumer_app_id'),
            'client_secret' => config('services.facebook.consumer_app_secret'),
            'redirect_uri' => $callbackUrl,
            'code' => $request->input('code'),
        ]);

        if (! $tokenResponse->successful()) {
            Log::error('Facebook login: token exchange failed', [
                'status' => $tokenResponse->status(),
                'body' => $tokenResponse->body(),
                'callback_url' => $callbackUrl,
            ]);

            return redirect()->route('login')->with('error', 'Failed to authenticate with Facebook. Please try again.');
        }

        $profileResponse = Http::get('https://graph.facebook.com/v20.0/me', [
            'fields' => 'id,name,email',
            'access_token' => $tokenResponse->json('access_token'),
        ]);

        if (! $profileResponse->successful()) {
            Log::error('Facebook login: profile fetch failed', [
                'status' => $profileResponse->status(),
                'body' => $profileResponse->body(),
            ]);

            return redirect()->route('login')->with('error', 'Failed to retrieve Facebook profile. Please try again.');
        }

        $profile = $profileResponse->json();
        $facebookId = $profile['id'];
        $name = $profile['name'] ?? 'Facebook User';
        $email = $profile['email'] ?? null;

        $user = User::where('facebook_id', $facebookId)->first();

        if (! $user && $email) {
            $user = User::where('email', $email)->first();
            if ($user) {
                $user->update(['facebook_id' => $facebookId]);
            }
        }

        if (! $user) {
            if (! $email) {
                return redirect()->route('login')->with('error', 'Your Facebook account did not share an email address. Please register manually.');
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'facebook_id' => $facebookId,
                'password' => Str::random(32),
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
