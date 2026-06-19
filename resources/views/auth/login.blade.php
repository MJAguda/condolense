<x-layouts.app>
    <x-slot:title>Sign In — CondoLense</x-slot>

    <div class="min-h-[70vh] flex items-center justify-center">
        <div class="w-full mx-auto" style="max-width: 24rem">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-gray-900" style="font-family:'Cinzel',serif;">Sign in to CondoLense</h1>
                <p class="text-gray-500 text-sm mt-2">Your AI-powered lead inbox for Metro Manila & Cebu</p>
            </div>

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('login.store') }}" method="POST" class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 @error('email') border-red-400 @enderror"
                           style="focus-ring-color:#0F766E;" onfocus="this.style.borderColor='#0F766E';this.style.boxShadow='0 0 0 3px rgba(15,118,110,0.15)'" onblur="this.style.borderColor='';this.style.boxShadow=''">
                    @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none"
                           onfocus="this.style.borderColor='#0F766E';this.style.boxShadow='0 0 0 3px rgba(15,118,110,0.15)'" onblur="this.style.borderColor='';this.style.boxShadow=''">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="remember" name="remember" class="rounded border-gray-300 text-indigo-600">
                    <label for="remember" class="text-sm text-gray-600">Remember me</label>
                </div>

                <button type="submit"
                        class="w-full text-white font-semibold py-2 rounded-lg text-sm cursor-pointer"
                        style="background:#0F766E;transition:background 200ms;"
                        onmouseover="this.style.background='#0D5F59'" onmouseout="this.style.background='#0F766E'">
                    Sign In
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
                Don't have an account?
                <a href="{{ route('register') }}" class="font-medium" style="color:#0F766E;">Register</a>
            </p>

            <p class="text-center text-xs text-gray-400 mt-3">
                <a href="{{ route('privacy') }}" class="hover:underline">Privacy Policy</a>
            </p>
        </div>
    </div>
</x-layouts.app>
