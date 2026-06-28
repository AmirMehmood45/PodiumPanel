<x-app-layout>
    <x-slot name="header">
        Reports & Analytics
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6">
        <!-- Key Metrics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h3 class="text-sm font-medium text-slate-500 mb-1">Income This Month</h3>
                <p class="text-3xl font-bold text-slate-900">{!! \App\Helpers\CurrencyHelper::format($incomeThisMonth) !!}</p>
                <p class="text-xs mt-2 {{ $incomeThisMonth >= $incomeLastMonth ? 'text-emerald-600' : 'text-red-600' }}">
                    @if($incomeLastMonth > 0)
                        {{ $incomeThisMonth >= $incomeLastMonth ? '+' : '' }}{{ round((($incomeThisMonth - $incomeLastMonth) / $incomeLastMonth) * 100, 1) }}% vs last month
                    @else
                        100% vs last month
                    @endif
                </p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h3 class="text-sm font-medium text-slate-500 mb-1">Income Last Month</h3>
                <p class="text-3xl font-bold text-slate-900">{!! \App\Helpers\CurrencyHelper::format($incomeLastMonth) !!}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h3 class="text-sm font-medium text-slate-500 mb-1">New Clients</h3>
                <p class="text-3xl font-bold text-slate-900">{{ $newClientsThisMonth }}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h3 class="text-sm font-medium text-slate-500 mb-1">Tickets Opened</h3>
                <p class="text-3xl font-bold text-slate-900">{{ $ticketsThisMonth }}</p>
            </div>
        </div>

        <!-- Charts -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
            <h3 class="text-lg font-bold text-slate-900 mb-6">Income Overview (Last 6 Months)</h3>
            <div class="relative h-72 w-full">
                <!-- Using simple CSS bars for a clean chart representation without JS dependencies -->
                <div class="absolute inset-0 flex items-end justify-between px-4 pb-8 pt-4">
                    @php
                        $maxIncome = max($monthlyIncome) > 0 ? max($monthlyIncome) : 1;
                    @endphp
                    
                    @foreach($monthlyIncome as $month => $total)
                        @php
                            $heightPercentage = ($total / $maxIncome) * 100;
                        @endphp
                        <div class="flex flex-col items-center w-1/6 group cursor-pointer">
                            <div class="relative w-full flex justify-center h-56 items-end">
                                <div class="w-16 bg-indigo-500 hover:bg-indigo-600 rounded-t-md transition-all duration-300" style="height: {{ $heightPercentage }}%;"></div>
                                <!-- Tooltip -->
                                <div class="absolute bottom-full mb-2 opacity-0 group-hover:opacity-100 transition-opacity bg-slate-800 text-white text-xs py-1 px-2 rounded whitespace-nowrap z-10 pointer-events-none">
                                    {!! \App\Helpers\CurrencyHelper::format($total) !!}
                                </div>
                            </div>
                            <span class="text-xs text-slate-500 mt-4 font-medium">{{ $month }}</span>
                        </div>
                    @endforeach
                </div>
                <!-- Grid Lines -->
                <div class="absolute inset-x-0 bottom-8 border-t border-slate-200"></div>
                <div class="absolute inset-x-0 bottom-1/2 border-t border-slate-100 border-dashed"></div>
                <div class="absolute inset-x-0 top-4 border-t border-slate-100 border-dashed"></div>
            </div>
        </div>
    </div>
</x-app-layout>
