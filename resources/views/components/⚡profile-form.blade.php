<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component {
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public bool $profileSaved = false;

    public string $currentPassword = '';
    public string $newPassword = '';
    public string $newPasswordConfirmation = '';
    public bool $passwordSaved = false;
    public ?string $passwordError = null;

    public string $redditUsername = '';
    public string $telegramUsername = '';
    public bool $socialSaved = false;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->redditUsername = $user->reddit_username ?? '';
        $this->telegramUsername = $user->telegram_username ?? '';
    }

    public function saveProfile(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users')->ignore(auth()->id())],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        auth()->user()->update($data);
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

    public function saveSocial(): void
    {
        $data = $this->validate([
            'redditUsername' => ['nullable', 'string', 'max:50'],
            'telegramUsername' => ['nullable', 'string', 'max:50'],
        ]);

        auth()->user()->update([
            'reddit_username' => $data['redditUsername'] ?: null,
            'telegram_username' => $data['telegramUsername'] ?: null,
        ]);

        $this->socialSaved = true;
    }
};
?>

<div class="space-y-6">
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
                <input type="email" wire:model="email"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('email') border-red-400 @enderror">
                @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone <span class="text-gray-400 font-normal">(optional)</span></label>
                <input type="text" wire:model="phone" placeholder="+63 9XX XXX XXXX"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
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

    {{-- Social Media Accounts --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h2 class="text-base font-semibold text-gray-900 mb-1">Social Media Accounts</h2>
        <p class="text-sm text-gray-500 mb-4">Link your accounts to track your own activity and get better lead context.</p>

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <img src="/logos/reddit.png" width="14" height="14" class="inline-block mr-1" alt="Reddit">
                    Reddit Username
                </label>
                <div class="flex items-center gap-2">
                    <span class="text-sm text-gray-400">u/</span>
                    <input type="text" wire:model="redditUsername" placeholder="your_username"
                           class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                @if($redditUsername)
                    <a href="https://reddit.com/u/{{ ltrim($redditUsername, 'u/') }}" target="_blank" rel="noopener noreferrer"
                       class="text-xs text-indigo-500 hover:text-indigo-700 mt-1 inline-block">
                        View Reddit profile ↗
                    </a>
                @endif
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <img src="/logos/telegram.png" width="14" height="14" class="inline-block mr-1" alt="Telegram">
                    Telegram Username
                </label>
                <div class="flex items-center gap-2">
                    <span class="text-sm text-gray-400">@</span>
                    <input type="text" wire:model="telegramUsername" placeholder="your_handle"
                           class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                @if($telegramUsername)
                    <a href="https://t.me/{{ ltrim($telegramUsername, '@') }}" target="_blank" rel="noopener noreferrer"
                       class="text-xs text-indigo-500 hover:text-indigo-700 mt-1 inline-block">
                        View Telegram profile ↗
                    </a>
                @endif
            </div>
        </div>

        <div class="mt-5 flex items-center gap-3">
            <button wire:click="saveSocial" wire:loading.attr="disabled"
                    class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                <span wire:loading.remove wire:target="saveSocial">Save Accounts</span>
                <span wire:loading wire:target="saveSocial">Saving...</span>
            </button>
            @if($socialSaved)
                <span class="text-green-600 text-sm">Social accounts updated.</span>
            @endif
        </div>
    </div>
</div>
