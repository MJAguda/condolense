<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $outreachSample = '';

    public bool $profileSaved = false;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public bool $passwordSaved = false;

    public ?string $passwordError = null;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->outreachSample = $user->outreach_sample ?? '';
    }

    public function saveProfile(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users')->ignore(auth()->id())],
            'phone' => ['nullable', 'string', 'max:20'],
            'outreachSample' => ['nullable', 'string', 'max:1000'],
        ]);

        auth()->user()->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'outreach_sample' => $data['outreachSample'],
        ]);
        $this->profileSaved = true;
    }

    public function savePassword(): void
    {
        $this->passwordError = null;
        $this->passwordSaved = false;

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8'],
            'newPasswordConfirmation' => ['required', 'string', 'same:newPassword'],
        ]);

        if (! Hash::check($this->currentPassword, auth()->user()->password)) {
            $this->passwordError = 'Current password is incorrect.';

            return;
        }

        auth()->user()->update(['password' => $this->newPassword]);
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->passwordSaved = true;
    }
};
?>

<div class="space-y-6">
    {{-- Session flash messages --}}
    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Personal Information --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h2 class="text-base font-semibold text-gray-900 mb-4">Personal Information</h2>

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" wire:model="name"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror">
                @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                @if(str_starts_with(auth()->user()->email, 'fb_') && str_ends_with(auth()->user()->email, '@placeholder.condolense'))
                    <p class="text-amber-600 text-xs mb-1">Your Facebook account didn't share an email. Please set a real email address here.</p>
                @endif
                <input type="email" wire:model="email"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('email') border-red-400 @enderror">
                @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Phone <span class="text-gray-400 font-normal">(optional)</span>
                </label>
                <input type="text" wire:model="phone" placeholder="+63 9XX XXX XXXX"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Outreach Style Sample <span class="text-gray-400 font-normal">(optional)</span>
                </label>
                <textarea wire:model="outreachSample" rows="4"
                          placeholder="Paste a sample message you'd typically send to a buyer lead. The AI will mirror your tone and language when drafting outreach."
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none @error('outreachSample') border-red-400 @enderror"></textarea>
                @error('outreachSample') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                <p class="text-xs text-gray-400 mt-1">Max 1,000 characters. Used only to guide the AI — never sent anywhere.</p>
            </div>
        </div>

        <div class="mt-5 flex items-center gap-3">
            <button wire:click="saveProfile" wire:loading.attr="disabled"
                    class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                <span wire:loading.remove wire:target="saveProfile">Save Changes</span>
                <span wire:loading wire:target="saveProfile">Saving...</span>
            </button>
            @if($profileSaved)
                <span class="text-green-600 text-sm">Profile updated.</span>
            @endif
        </div>
    </div>

    {{-- Change Password --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h2 class="text-base font-semibold text-gray-900 mb-4">Change Password</h2>

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                <input type="password" wire:model="currentPassword"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('currentPassword') border-red-400 @enderror">
                @error('currentPassword') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                @if($passwordError) <p class="text-red-500 text-xs mt-1">{{ $passwordError }}</p> @endif
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                <input type="password" wire:model="newPassword"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('newPassword') border-red-400 @enderror">
                @error('newPassword') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                <input type="password" wire:model="newPasswordConfirmation"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('newPasswordConfirmation') border-red-400 @enderror">
                @error('newPasswordConfirmation') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="mt-5 flex items-center gap-3">
            <button wire:click="savePassword" wire:loading.attr="disabled"
                    class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                <span wire:loading.remove wire:target="savePassword">Update Password</span>
                <span wire:loading wire:target="savePassword">Updating...</span>
            </button>
            @if($passwordSaved)
                <span class="text-green-600 text-sm">Password updated.</span>
            @endif
        </div>
    </div>

    {{-- Connected Accounts --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h2 class="text-base font-semibold text-gray-900 mb-1">Connected Accounts</h2>
        <p class="text-sm text-gray-500 mb-5">
            Connect your accounts so CondoLense can open pre-filled messages when you reach out to leads.
        </p>

        <div class="space-y-5">
            {{-- Facebook Pages --}}
            @php $facebookPages = auth()->user()->facebookPages; @endphp
            @if($facebookPages->isNotEmpty())
                @foreach($facebookPages as $fbPage)
                    <div class="flex items-center justify-between gap-4 py-4 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <img src="/logos/facebook.png" width="28" height="28" alt="Facebook">
                            <div>
                                <p class="text-sm font-medium text-gray-900">Facebook Page</p>
                                <p class="text-xs text-green-600">
                                    Connected: <span class="font-semibold">{{ $fbPage->page_name }}</span>
                                </p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('auth.facebook.disconnect') }}">
                            @csrf
                            <input type="hidden" name="page_id" value="{{ $fbPage->page_id }}">
                            <button type="submit"
                                    class="text-xs text-red-500 hover:text-red-700 border border-red-200 hover:border-red-400 px-3 py-1.5 rounded-lg transition">
                                Disconnect
                            </button>
                        </form>
                    </div>
                @endforeach
                @if(config('services.facebook.business_app_id'))
                    <div class="pt-3">
                        <a href="{{ route('auth.facebook.redirect') }}"
                           class="text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 px-3 py-1.5 rounded-lg transition">
                            + Connect Another Page
                        </a>
                    </div>
                @endif
            @else
                <div class="flex items-center justify-between gap-4 py-4 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <img src="/logos/facebook.png" width="28" height="28" alt="Facebook">
                        <div>
                            <p class="text-sm font-medium text-gray-900">Facebook Page</p>
                            @if(config('services.facebook.business_app_id'))
                                <p class="text-xs text-gray-400">Not connected — connect to pull Messenger messages</p>
                            @else
                                <p class="text-xs text-gray-400">Set FACEBOOK_APP_ID_BUSINESS in .env to enable</p>
                            @endif
                        </div>
                    </div>
                    @if(config('services.facebook.business_app_id'))
                        <a href="{{ route('auth.facebook.redirect') }}"
                           class="text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 px-3 py-1.5 rounded-lg transition">
                            Connect Facebook Page
                        </a>
                    @endif
                </div>
            @endif

        </div>
    </div>
</div>
