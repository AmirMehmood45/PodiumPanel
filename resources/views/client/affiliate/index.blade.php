<x-app-layout>
    <x-slot name="header">
        Affiliate Dashboard
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-indigo-600 text-white rounded-2xl p-6 shadow-sm">
                <h3 class="text-indigo-100 font-medium text-sm mb-1">Total Referrals</h3>
                <p class="text-3xl font-bold">{{ $referredUsers->count() }}</p>
            </div>
            <div class="bg-emerald-600 text-white rounded-2xl p-6 shadow-sm">
                <h3 class="text-emerald-100 font-medium text-sm mb-1">Total Earned</h3>
                <p class="text-3xl font-bold">{{ \App\Helpers\CurrencyHelper::format($totalEarned) }}</p>
            </div>
            <div class="bg-white border border-slate-200 text-slate-800 rounded-2xl p-6 shadow-sm">
                <h3 class="text-slate-500 font-medium text-sm mb-1">Commission Rate</h3>
                <p class="text-3xl font-bold text-slate-900">10%</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Your Unique Referral Link</h2>
            <p class="text-slate-500 mb-6">Share this link with your network. When someone signs up and makes a purchase, you'll earn a 10% commission credited directly to your account balance.</p>
            
            <div class="flex items-center gap-4">
                <input type="text" readonly value="{{ $referralLink }}" class="flex-1 bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-slate-900 font-mono text-sm focus:outline-none" id="referralLinkInput">
                <button onclick="copyReferralLink()" class="bg-slate-800 hover:bg-slate-700 text-white font-bold py-3 px-6 rounded-xl shadow-sm transition-colors whitespace-nowrap">
                    Copy Link
                </button>
            </div>
            <p id="copySuccess" class="text-emerald-600 text-sm font-medium mt-2 hidden">Link copied to clipboard!</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
                <h3 class="font-bold text-slate-900">Your Referrals</h3>
            </div>
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Date Joined</th>
                        <th class="py-4 px-6 text-sm font-semibold text-slate-600 uppercase tracking-wider">Name</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($referredUsers as $referred)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-4 px-6 text-slate-500">{{ $referred->created_at->format('M d, Y') }}</td>
                        <td class="py-4 px-6 font-medium text-slate-900">{{ $referred->name }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="2" class="py-8 text-center text-slate-500">
                            You haven't referred anyone yet. Share your link to start earning!
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @push('scripts')
    <script>
        function copyReferralLink() {
            var copyText = document.getElementById("referralLinkInput");
            copyText.select();
            copyText.setSelectionRange(0, 99999); /* For mobile devices */
            navigator.clipboard.writeText(copyText.value);
            
            var successMsg = document.getElementById("copySuccess");
            successMsg.classList.remove("hidden");
            setTimeout(function() {
                successMsg.classList.add("hidden");
            }, 3000);
        }
    </script>
    @endpush
</x-app-layout>
