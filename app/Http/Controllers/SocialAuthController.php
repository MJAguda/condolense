<?php

namespace App\Http\Controllers;

use App\Services\FacebookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SocialAuthController
{
    public function __construct(private FacebookService $facebook) {}
    // ── Facebook Page OAuth ───────────────────────────────────────────────────

    public function facebookRedirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('facebook_oauth_state', $state);

        $url = 'https://www.facebook.com/v20.0/dialog/oauth?'.http_build_query([
            'client_id' => config('services.facebook.business_app_id'),
            'redirect_uri' => route('auth.facebook.callback'),
            'scope' => 'pages_messaging,pages_read_engagement,pages_show_list,pages_read_user_content,pages_manage_engagement,pages_manage_metadata',
            'state' => $state,
            'response_type' => 'code',
        ]);

        return redirect($url);
    }

    public function facebookCallback(Request $request): RedirectResponse
    {
        if ($request->input('state') !== $request->session()->pull('facebook_oauth_state')) {
            return redirect()->route('profile')->with('error', 'Invalid OAuth state. Please try again.');
        }

        if ($request->has('error')) {
            return redirect()->route('profile')->with('error', 'Facebook authorization was denied.');
        }

        // Exchange code for short-lived user token
        $tokenResponse = Http::get('https://graph.facebook.com/v20.0/oauth/access_token', [
            'client_id' => config('services.facebook.business_app_id'),
            'client_secret' => config('services.facebook.business_app_secret'),
            'redirect_uri' => route('auth.facebook.callback'),
            'code' => $request->input('code'),
        ]);

        if (! $tokenResponse->successful()) {
            return redirect()->route('profile')->with('error', 'Failed to obtain Facebook access token.');
        }

        $shortLivedToken = $tokenResponse->json('access_token');

        // Exchange for long-lived user token (valid ~60 days)
        $longTokenResponse = Http::get('https://graph.facebook.com/v20.0/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => config('services.facebook.business_app_id'),
            'client_secret' => config('services.facebook.business_app_secret'),
            'fb_exchange_token' => $shortLivedToken,
        ]);

        $userToken = $longTokenResponse->successful()
            ? $longTokenResponse->json('access_token')
            : $shortLivedToken;

        // Get the pages this user manages — Page Access Tokens are long-lived here
        $pagesResponse = Http::get('https://graph.facebook.com/v20.0/me/accounts', [
            'access_token' => $userToken,
            'fields' => 'id,name,access_token',
        ]);

        if (! $pagesResponse->successful() || empty($pagesResponse->json('data'))) {
            return redirect()->route('profile')->with('error', 'No Facebook Pages found on this account. Make sure you are an admin of at least one Page.');
        }

        // Use the first page (agents typically manage one real estate page)
        $page = $pagesResponse->json('data.0');

        auth()->user()->update([
            'facebook_page_id' => $page['id'],
            'facebook_page_name' => $page['name'],
            'facebook_page_access_token' => $page['access_token'],
        ]);

        $this->facebook->subscribePageToWebhook($page['access_token'], $page['id']);

        return redirect()->route('profile')->with('success', 'Facebook Page "'.$page['name'].'" connected!');
    }

    public function facebookDisconnect(): RedirectResponse
    {
        auth()->user()->update([
            'facebook_page_id' => null,
            'facebook_page_name' => null,
            'facebook_page_access_token' => null,
        ]);

        return redirect()->route('profile')->with('success', 'Facebook Page disconnected.');
    }
}
