<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Developer API Access') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- API Tokens Info / Action -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">API Tokens</h3>
                <p class="text-sm text-gray-600 mb-6">
                    API tokens allow third-party services to authenticate with our application on your behalf. Keep these tokens secure.
                </p>

                @if(session('flash_token'))
                    <div class="p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50 flex items-center justify-between">
                        <div>
                            <span class="font-medium">New Token:</span>
                            <code class="ml-2 bg-white px-2 py-1 rounded border border-green-200 select-all">{{ session('flash_token') }}</code>
                        </div>
                        <p class="text-xs ml-4">Please copy your new API token. For your security, it won't be shown again.</p>
                    </div>
                @endif

                <form action="{{ route('client.api-tokens.store') }}" method="POST" class="flex flex-col sm:flex-row gap-4 sm:items-end">
                    @csrf
                    <div class="flex-1 w-full">
                        <label for="name" class="block text-sm font-medium text-gray-700">Token Name</label>
                        <input type="text" name="name" id="name" required placeholder="e.g. Zapier Integration" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>
                    <button type="submit" class="w-full sm:w-auto sm:shrink-0 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded shadow-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Create Token
                    </button>
                </form>
            </div>

            <!-- List Active Tokens -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Active Tokens</h3>

                @if($tokens->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Used</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($tokens as $token)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ $token->name }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $token->last_used_at ? $token->last_used_at->diffForHumans() : 'Never' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <form action="{{ route('client.api-tokens.destroy', $token->id) }}" method="POST" data-confirm="Are you sure you want to revoke this API token? Any applications using it will immediately lose access.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 px-3 py-1 rounded-md transition-colors">Revoke</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-8">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No API tokens</h3>
                        <p class="mt-1 text-sm text-gray-500">You haven't created any API tokens yet.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
