<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Register Domain') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Search Box -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 bg-white border-b border-gray-200">
                    <form action="{{ route('client.domains.search') }}" method="GET" class="flex gap-4">
                        <input type="text" name="domain" value="{{ request('domain') }}" placeholder="Find your perfect domain name..." class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" required>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded">
                            Search
                        </button>
                    </form>
                </div>
            </div>

            <!-- Results -->
            @if(request()->has('domain'))
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        @if($available)
                            <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
                                <div class="flex">
                                    <div class="ml-3">
                                        <p class="text-sm text-green-700 font-bold">
                                            Congratulations! {{ $query }} is available!
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <form action="{{ route('client.domains.store') }}" method="POST" class="mt-4">
                                @csrf
                                <input type="hidden" name="domain_name" value="{{ $query }}">
                                
                                <div class="flex items-center justify-between border p-4 rounded-lg">
                                    <div>
                                        <h4 class="font-bold text-lg">{{ $query }}</h4>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <select name="years" class="rounded-md border-gray-300 shadow-sm">
                                            <option value="1">1 Year</option>
                                            <option value="2">2 Years</option>
                                            <option value="3">3 Years</option>
                                            <option value="5">5 Years</option>
                                        </select>
                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                            Add to Cart
                                        </button>
                                    </div>
                                </div>
                            </form>

                        @else
                            <div class="bg-red-50 border-l-4 border-red-400 p-4">
                                <div class="flex">
                                    <div class="ml-3">
                                        <p class="text-sm text-red-700 font-bold">
                                            Sorry, {{ $query }} is already taken.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Pricing Table -->
            <div class="mt-8 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-bold mb-4">Domain Pricing</h3>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left">TLD</th>
                                <th class="px-4 py-2 text-left">Register</th>
                                <th class="px-4 py-2 text-left">Transfer</th>
                                <th class="px-4 py-2 text-left">Renew</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pricing as $tld => $price)
                            <tr class="border-t">
                                <td class="px-4 py-3 font-bold">{{ $tld }}</td>
                                <td class="px-4 py-3">${{ $price['register'] }}</td>
                                <td class="px-4 py-3">${{ $price['transfer'] }}</td>
                                <td class="px-4 py-3">${{ $price['renew'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
