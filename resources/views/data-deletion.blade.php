<x-layouts.app>
    <x-slot:title>Data Deletion Instructions — CondoLense</x-slot>

    <div class="max-w-3xl mx-auto px-6 py-10">
        <h1 class="text-3xl font-bold mb-2">User Data Deletion Instructions</h1>
        <p class="text-sm text-gray-500 mb-10">Last updated: June 2025</p>

        <div class="space-y-8 leading-relaxed">

            <section>
                <h2 class="text-xl font-semibold mb-3">What Data We Store</h2>
                <p class="mb-3">When you connect your Facebook account or Facebook Page to CondoLense, we may store:</p>
                <ul class="list-disc list-inside space-y-2 ml-2">
                    <li>Your Facebook name and email address</li>
                    <li>Facebook Page access tokens for connected Pages</li>
                    <li>Lead data sourced from your Pages (post content, commenter names, timestamps)</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold mb-3">How to Request Data Deletion</h2>
                <p class="mb-4">To request deletion of all data associated with your account, email us at:</p>
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-5 mb-4 space-y-3">
                    <div>
                        <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Email</p>
                        <p class="font-mono font-medium">condolense.realestate@gmail.com</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Subject line</p>
                        <p class="font-mono font-medium">Data Deletion Request</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Include in the body</p>
                        <p>Your Facebook name or email address so we can locate your account.</p>
                    </div>
                </div>
                <p>We will delete your data within <strong>30 days</strong> and send a confirmation reply.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold mb-3">Disconnect Facebook Immediately</h2>
                <p>To remove your Facebook Page tokens right away without deleting your account, go to your <strong>Profile</strong> page and click <strong>Disconnect</strong> next to any connected Page. This removes the stored access token immediately.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold mb-3">Questions</h2>
                <p>See our <a href="{{ route('privacy') }}" class="text-blue-600 hover:underline">Privacy Policy</a> or email <span class="font-mono">mark.jayson.aguda@gmail.com</span> for any other privacy questions.</p>
            </section>

        </div>
    </div>
</x-layouts.app>
