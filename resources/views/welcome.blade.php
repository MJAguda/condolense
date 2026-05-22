<x-layouts.app>
    <x-slot:title>CondoLense — AI Condo Lead Finder</x-slot>

    <div class="min-h-[70vh] flex flex-col items-center justify-center text-center px-4">
        <div class="max-w-2xl">
            <div class="inline-flex items-center gap-2 bg-indigo-50 text-indigo-700 text-sm font-medium px-3 py-1 rounded-full mb-6">
                <span>🏙️</span>
                <span>Metro Manila Real Estate · AI-Powered</span>
            </div>

            <h1 class="text-4xl sm:text-5xl font-bold text-gray-900 mb-4 leading-tight">
                We mourn bad leads<br>
                <span class="text-indigo-600">so you don't have to.</span>
            </h1>

            <p class="text-lg text-gray-500 mb-8 max-w-xl mx-auto">
                CondoLense scans social posts, scores buyer intent 0-100 using Claude AI,
                and drafts personalized outreach messages in Filipino/Taglish — so you spend
                time on real buyers, not noise.
            </p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="/demo"
                   class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-lg transition">
                    Browse Demo Leads
                </a>
                <a href="/submit"
                   class="bg-white hover:bg-gray-50 text-gray-700 font-semibold px-6 py-3 rounded-lg border border-gray-200 transition">
                    Submit a Post
                </a>
            </div>
        </div>

        <div class="mt-16 grid grid-cols-1 sm:grid-cols-3 gap-6 max-w-3xl w-full text-left">
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <div class="text-2xl mb-2">AI</div>
                <h3 class="font-semibold text-gray-900 mb-1">AI Classification</h3>
                <p class="text-sm text-gray-500">Gemini 1.5 Flash reads posts and detects buyer signals — budget, location, urgency, unit type.</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <div class="text-2xl mb-2">0-100</div>
                <h3 class="font-semibold text-gray-900 mb-1">Lead Scoring</h3>
                <p class="text-sm text-gray-500">Every post gets a score. Filter by quality so you always work the hottest leads first.</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <div class="text-2xl mb-2">TL</div>
                <h3 class="font-semibold text-gray-900 mb-1">Personalized Outreach</h3>
                <p class="text-sm text-gray-500">Gemini 1.5 Flash drafts Taglish messages referencing the buyer's exact needs — not a template.</p>
            </div>
        </div>
    </div>
</x-layouts.app>
