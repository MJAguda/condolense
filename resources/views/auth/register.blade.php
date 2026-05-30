<x-layouts.app>
    <x-slot:title>Create Account — CondoLense</x-slot>

    <div class="min-h-[70vh] flex items-center justify-center">
        <div class="w-full mx-auto" style="max-width: 24rem">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Create your account</h1>
                <p class="text-gray-500 text-sm mt-1">Start finding condo buyers in Metro Manila & Cebu</p>
            </div>

            <form action="{{ route('register.store') }}" method="POST" class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror">
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('email') border-red-400 @enderror">
                    @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('password') border-red-400 @enderror">
                    @error('password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 rounded-lg text-sm transition">
                    Create Account
                </button>
            </form>

            @if(config('services.facebook.consumer_app_id'))
                <div class="flex items-center gap-3 my-4">
                    <div class="flex-1 border-t border-gray-200"></div>
                    <span class="text-xs text-gray-400">or</span>
                    <div class="flex-1 border-t border-gray-200"></div>
                </div>

                <a href="{{ route('auth.facebook.login') }}"
                   class="flex items-center justify-center gap-2 w-full border border-gray-300 hover:bg-gray-50 text-gray-700 font-semibold py-2 rounded-lg text-sm transition">
                    <img src="/logos/facebook.png" width="18" height="18" alt="Facebook">
                    Continue with Facebook
                </a>
            @endif

            <p class="text-center text-sm text-gray-500 mt-4">
                Already have an account?
                <a href="{{ route('login') }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Sign in</a>
            </p>

            <p class="text-center text-xs text-gray-400 mt-3">
                <a href="{{ route('privacy') }}" class="hover:underline">Privacy Policy</a>
            </p>
        </div>
    </div>
</x-layouts.app>
