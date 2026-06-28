<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Domain Details: ') }} {{ $domain->domain_name }}
            </h2>
            <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full 
                @if($domain->status === 'active') bg-green-100 text-green-800 
                @elseif($domain->status === 'pending') bg-yellow-100 text-yellow-800 
                @else bg-red-100 text-red-800 @endif">
                {{ ucfirst($domain->status) }}
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-lg font-bold border-b pb-2 mb-4">Registration Information</h3>
                            <div class="mb-4">
                                <span class="text-gray-500 block text-sm">Registration Date</span>
                                <span class="font-medium">{{ $domain->registration_date ? $domain->registration_date->format('Y-m-d') : 'Pending' }}</span>
                            </div>
                            <div class="mb-4">
                                <span class="text-gray-500 block text-sm">Expiry Date</span>
                                <span class="font-medium">{{ $domain->expiry_date ? $domain->expiry_date->format('Y-m-d') : 'Pending' }}</span>
                            </div>
                            <div class="mb-4">
                                <span class="text-gray-500 block text-sm">Recurring Amount</span>
                                <span class="font-medium">${{ $domain->recurring_amount }} / year</span>
                            </div>
                            <div class="mb-4">
                                <span class="text-gray-500 block text-sm">Auto Renew</span>
                                <span class="font-medium {{ $domain->auto_renew ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $domain->auto_renew ? 'Enabled' : 'Disabled' }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-lg font-bold border-b pb-2 mb-4">Nameservers</h3>
                            <div class="bg-gray-50 p-4 rounded border">
                                @if(is_array($domain->nameservers) && count($domain->nameservers) > 0)
                                    <ul class="list-disc pl-5">
                                        @foreach($domain->nameservers as $ns)
                                            <li class="font-mono text-sm">{{ $ns }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-gray-500 italic">No nameservers assigned yet.</p>
                                @endif
                            </div>
                            <div class="mt-4">
                                <a href="{{ route('client.domains.dns', $domain) }}" class="inline-flex items-center px-4 py-2 bg-indigo-50 border border-indigo-200 rounded-lg text-sm font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors">
                                    <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                                    Manage Nameservers
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
