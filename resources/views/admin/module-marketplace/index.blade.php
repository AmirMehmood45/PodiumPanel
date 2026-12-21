<x-app-layout>
    <x-slot name="header">
        Module Marketplace
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        @if(session('status'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-lg border border-emerald-100 font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 text-red-700 p-4 rounded-lg border border-red-100 font-medium">
                {{ session('error') }}
            </div>
        @endif

        <section class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Signed Packages</h2>
                <span class="text-sm text-slate-500">{{ count($availablePackages) }} available</span>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse($availablePackages as $package)
                    <div class="px-6 py-4 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">
                                {{ $package['manifest']['name'] ?? $package['file'] }}
                                @if(isset($package['manifest']['version']))
                                    <span class="text-sm font-medium text-slate-500">v{{ $package['manifest']['version'] }}</span>
                                @endif
                            </h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $package['manifest']['description'] ?? implode(' ', $package['errors']) }}</p>
                            <p class="mt-2 text-xs font-mono text-slate-500">{{ $package['file'] }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.module-marketplace.install') }}" data-confirm="Install this signed marketplace package?">
                            @csrf
                            <input type="hidden" name="package" value="{{ $package['file'] }}">
                            <button type="submit" @disabled(! $package['installable']) class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-500 disabled:cursor-not-allowed disabled:bg-slate-300">
                                Install
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="px-6 py-8 text-sm text-slate-500">No signed packages found.</div>
                @endforelse
            </div>
        </section>

        <section class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Installed Modules</h2>
                <span class="text-sm text-slate-500">{{ count($installedModules) }} installed</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-500">Module</th>
                            <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-500">Contract</th>
                            <th class="px-6 py-3 text-left text-xs font-bold uppercase text-slate-500">State</th>
                            <th class="px-6 py-3 text-right text-xs font-bold uppercase text-slate-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach($installedModules as $module)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">{{ $module['name'] }}</div>
                                    <div class="text-sm text-slate-500">{{ $module['alias'] }} v{{ $module['version'] }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $module['status'] }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex px-2 py-1 text-xs font-bold rounded-full {{ $module['enabled'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $module['enabled'] ? 'Enabled' : 'Disabled' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if($module['enabled'])
                                        <form method="POST" action="{{ route('admin.module-marketplace.disable', $module['name']) }}" data-confirm="Disable this installed module?">
                                            @csrf
                                            <button type="submit" class="px-3 py-2 rounded-lg bg-slate-800 text-white text-sm font-bold hover:bg-slate-700">Disable</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.module-marketplace.enable', $module['name']) }}" data-confirm="Enable this installed module?">
                                            @csrf
                                            <button type="submit" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-500">Enable</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
