<section>
    <header>
        <h2 class="text-lg font-medium text-slate-900">
            {{ __('Recent Account Activity') }}
        </h2>

        <p class="mt-1 text-sm text-slate-600">
            {{ __('Review your recent account activity to ensure there is no unauthorized access.') }}
        </p>
    </header>

    <div class="mt-6">
        @if($activityLogs->isEmpty())
            <p class="text-sm text-slate-500">{{ __('No recent activity found.') }}</p>
        @else
            <div class="overflow-x-auto border rounded-xl border-slate-200">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-slate-900">{{ __('Action') }}</th>
                            <th class="px-4 py-3 font-semibold text-slate-900">{{ __('Date') }}</th>
                            <th class="px-4 py-3 font-semibold text-slate-900">{{ __('IP Address') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($activityLogs as $log)
                            <tr>
                                <td class="px-4 py-3 text-slate-700">
                                    <div class="font-medium text-slate-900">{{ $log->action }}</div>
                                    <div class="text-xs text-slate-500 truncate max-w-xs" title="{{ $log->description }}">{{ $log->description }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-500">
                                    {{ $log->created_at->format('M d, Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3 text-slate-500 font-mono text-xs">
                                    {{ $log->ip_address ?? 'Unknown' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
