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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-medium text-slate-500 mb-1">Current MRR</h3>
                        <p class="text-3xl font-bold text-slate-900">{!! \App\Helpers\CurrencyHelper::format($mrrSummary['current_mrr']) !!}</p>
                    </div>
                    <a href="{{ route('admin.reports.export', ['report' => 'mrr']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">CSV</a>
                </div>
                <dl class="mt-5 grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <dt class="text-slate-500">Billable</dt>
                        <dd class="font-bold text-slate-900">{{ $mrrSummary['billable_services'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Suspended</dt>
                        <dd class="font-bold text-slate-900">{{ $mrrSummary['suspended_services'] }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h3 class="text-sm font-medium text-slate-500 mb-1">Service Churn This Month</h3>
                <p class="text-3xl font-bold text-slate-900">{{ $mrrSummary['churned_services_this_month'] }}</p>
                <p class="mt-5 text-sm text-slate-500">Lost MRR</p>
                <p class="text-xl font-black text-rose-700">{!! \App\Helpers\CurrencyHelper::format($mrrSummary['lost_mrr_this_month']) !!}</p>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-medium text-slate-500 mb-1">Accounts Receivable</h3>
                        <p class="text-3xl font-bold text-slate-900">{!! \App\Helpers\CurrencyHelper::format(collect($agingBuckets)->sum('balance')) !!}</p>
                    </div>
                    <a href="{{ route('admin.reports.export', ['report' => 'aging']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">CSV</a>
                </div>
                <p class="mt-5 text-sm text-slate-500">{{ collect($agingBuckets)->sum('count') }} open invoices with outstanding balances</p>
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

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">A/R Aging</h3>
                    <a href="{{ route('admin.reports.export', ['report' => 'aging']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Bucket</th>
                                <th class="px-6 py-3 font-bold text-right">Invoices</th>
                                <th class="px-6 py-3 font-bold text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($agingBuckets as $bucket)
                                <tr>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ $bucket['label'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ $bucket['count'] }}</td>
                                    <td class="px-6 py-4 text-right font-black text-slate-900">{{ \App\Helpers\CurrencyHelper::format($bucket['balance']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">Tax Summary</h3>
                    <a href="{{ route('admin.reports.export', ['report' => 'tax']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Currency</th>
                                <th class="px-6 py-3 font-bold text-right">Invoices</th>
                                <th class="px-6 py-3 font-bold text-right">Subtotal</th>
                                <th class="px-6 py-3 font-bold text-right">Tax</th>
                                <th class="px-6 py-3 font-bold text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($taxSummary as $row)
                                <tr>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ $row->currency }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ $row->invoice_count }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ \App\Helpers\CurrencyHelper::format($row->subtotal) }}</td>
                                    <td class="px-6 py-4 text-right font-bold text-slate-900">{{ \App\Helpers\CurrencyHelper::format($row->tax) }}</td>
                                    <td class="px-6 py-4 text-right font-black text-slate-900">{{ \App\Helpers\CurrencyHelper::format($row->total) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-center text-slate-500">No paid taxable invoices this month.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">Product Revenue</h3>
                    <a href="{{ route('admin.reports.export', ['report' => 'product_revenue']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Product</th>
                                <th class="px-6 py-3 font-bold">Type</th>
                                <th class="px-6 py-3 font-bold text-right">Invoices</th>
                                <th class="px-6 py-3 font-bold text-right">Subtotal</th>
                                <th class="px-6 py-3 font-bold text-right">Tax</th>
                                <th class="px-6 py-3 font-bold text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($productRevenueSummary as $row)
                                <tr>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ $row['product'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ ucfirst(str_replace('_', ' ', $row['type'])) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ $row['invoice_count'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['subtotal']) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['tax']) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-900 font-black">{{ \App\Helpers\CurrencyHelper::format($row['total']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-6 text-center text-slate-500">No paid product line items this month.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">Client Cohorts</h3>
                    <a href="{{ route('admin.reports.export', ['report' => 'client_cohorts']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Cohort</th>
                                <th class="px-6 py-3 font-bold text-right">New</th>
                                <th class="px-6 py-3 font-bold text-right">Paying</th>
                                <th class="px-6 py-3 font-bold text-right">Active Services</th>
                                <th class="px-6 py-3 font-bold text-right">MRR</th>
                                <th class="px-6 py-3 font-bold text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($clientCohortSummary as $row)
                                <tr>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ $row['cohort'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ $row['new_clients'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ $row['paying_clients'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ $row['active_services'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['mrr']) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-900 font-black">{{ \App\Helpers\CurrencyHelper::format($row['paid_revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                <h3 class="text-lg font-bold text-slate-900">Tax Jurisdictions</h3>
                <a href="{{ route('admin.reports.export', ['report' => 'tax_jurisdictions']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 font-bold">Country</th>
                            <th class="px-6 py-3 font-bold">State</th>
                            <th class="px-6 py-3 font-bold">Currency</th>
                            <th class="px-6 py-3 font-bold text-right">Invoices</th>
                            <th class="px-6 py-3 font-bold text-right">Subtotal</th>
                            <th class="px-6 py-3 font-bold text-right">Tax</th>
                            <th class="px-6 py-3 font-bold text-right">Effective Rate</th>
                            <th class="px-6 py-3 font-bold text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($taxJurisdictionSummary as $row)
                            <tr>
                                <td class="px-6 py-4 font-bold text-slate-900">{{ $row['country'] }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $row['state'] }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ $row['currency'] }}</td>
                                <td class="px-6 py-4 text-right text-slate-600">{{ $row['invoice_count'] }}</td>
                                <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['subtotal']) }}</td>
                                <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['tax']) }}</td>
                                <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ number_format($row['effective_tax_rate'], 2) }}%</td>
                                <td class="px-6 py-4 text-right text-slate-900 font-black">{{ \App\Helpers\CurrencyHelper::format($row['total']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-6 text-center text-slate-500">No paid tax jurisdiction data this month.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                <h3 class="text-lg font-bold text-slate-900">Order Operations</h3>
                <a href="{{ route('admin.reports.export', ['report' => 'orders']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 font-bold">Status</th>
                            <th class="px-6 py-3 font-bold text-right">Orders</th>
                            <th class="px-6 py-3 font-bold text-right">Invoice Linked</th>
                            <th class="px-6 py-3 font-bold text-right">Service Linked</th>
                            <th class="px-6 py-3 font-bold text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($orderOperationsSummary as $row)
                            <tr>
                                <td class="px-6 py-4 font-bold text-slate-900">{{ ucfirst(str_replace('_', ' ', $row['status'])) }}</td>
                                <td class="px-6 py-4 text-right text-slate-600">{{ $row['orders'] }}</td>
                                <td class="px-6 py-4 text-right text-slate-600">{{ $row['invoice_linked_orders'] }}</td>
                                <td class="px-6 py-4 text-right text-slate-600">{{ $row['service_linked_orders'] }}</td>
                                <td class="px-6 py-4 text-right text-slate-900 font-black">{{ \App\Helpers\CurrencyHelper::format($row['total_amount']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">Gateway Settlement</h3>
                    <a href="{{ route('admin.reports.export', ['report' => 'settlement']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Gateway</th>
                                <th class="px-6 py-3 font-bold">Currency</th>
                                <th class="px-6 py-3 font-bold text-right">Payments</th>
                                <th class="px-6 py-3 font-bold text-right">Refunds</th>
                                <th class="px-6 py-3 font-bold text-right">Net</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($gatewaySettlementSummary as $row)
                                <tr>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ ucfirst(str_replace('_', ' ', $row->gateway)) }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row->currency }}</td>
                                    <td class="px-6 py-4 text-right text-emerald-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row->gross_payments) }}</td>
                                    <td class="px-6 py-4 text-right text-rose-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row->refunds) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-900 font-black">{{ \App\Helpers\CurrencyHelper::format($row->net_settled) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-center text-slate-500">No settled gateway transactions yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">Ledger Reconciliation</h3>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.reports.export', ['report' => 'ledger']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Ledger CSV</a>
                        <a href="{{ route('admin.reports.export', ['report' => 'ledger_reconciliation']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Reconcile CSV</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Gateway</th>
                                <th class="px-6 py-3 font-bold">Currency</th>
                                <th class="px-6 py-3 font-bold text-right">Transactions</th>
                                <th class="px-6 py-3 font-bold text-right">Ledger</th>
                                <th class="px-6 py-3 font-bold text-right">Variance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ledgerReconciliationSummary as $row)
                                <tr>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ ucfirst(str_replace('_', ' ', $row['gateway'])) }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['currency'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['transaction_net']) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['ledger_net']) }}</td>
                                    <td class="px-6 py-4 text-right {{ abs($row['variance']) < 0.01 ? 'text-emerald-700' : 'text-rose-700' }} font-black">{{ \App\Helpers\CurrencyHelper::format($row['variance']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-center text-slate-500">No ledger-backed transactions yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50">
                    <h3 class="text-lg font-bold text-slate-900">Settlement Import</h3>
                </div>
                <form method="POST" action="{{ route('admin.reports.settlements.import') }}" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label for="settlement-csv" class="block text-xs font-bold text-slate-500 mb-1">Settlement CSV</label>
                        <textarea id="settlement-csv" name="settlement_csv" rows="8" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm font-mono" required>{{ old('settlement_csv') }}</textarea>
                        @error('settlement_csv')
                            <p class="mt-2 text-sm font-bold text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-slate-900 border border-transparent rounded-lg font-bold text-xs text-white uppercase tracking-widest hover:bg-slate-700 focus:bg-slate-700 active:bg-slate-950 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                        Import Settlements
                    </button>
                </form>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-slate-900">Provider Settlement Reconciliation</h3>
                    <a href="{{ route('admin.reports.export', ['report' => 'provider_settlement']) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-500">Export CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Gateway</th>
                                <th class="px-6 py-3 font-bold">Currency</th>
                                <th class="px-6 py-3 font-bold">Status</th>
                                <th class="px-6 py-3 font-bold text-right">Rows</th>
                                <th class="px-6 py-3 font-bold text-right">Provider</th>
                                <th class="px-6 py-3 font-bold text-right">Local</th>
                                <th class="px-6 py-3 font-bold text-right">Variance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($providerSettlementReconciliationSummary as $row)
                                <tr>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ ucfirst(str_replace('_', ' ', $row['gateway'])) }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $row['currency'] }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ str_replace('_', ' ', $row['status']) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-600">{{ $row['records'] }}</td>
                                    <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['provider_net']) }}</td>
                                    <td class="px-6 py-4 text-right text-slate-700 font-bold">{{ \App\Helpers\CurrencyHelper::format($row['local_net']) }}</td>
                                    <td class="px-6 py-4 text-right {{ abs($row['variance']) < 0.01 ? 'text-emerald-700' : 'text-rose-700' }} font-black">{{ \App\Helpers\CurrencyHelper::format($row['variance']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-6 text-center text-slate-500">No imported provider settlement rows yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 bg-slate-50/50">
                    <h3 class="text-lg font-bold text-slate-900">Provider Refunds</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 font-bold">Refund ID</th>
                                <th class="px-6 py-3 font-bold">Original</th>
                                <th class="px-6 py-3 font-bold">Invoice</th>
                                <th class="px-6 py-3 font-bold text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentProviderRefunds as $refund)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-xs text-slate-600">{{ $refund->transaction_id }}</td>
                                    <td class="px-6 py-4 font-mono text-xs text-slate-500">{{ $refund->refundedTransaction?->transaction_id ?? 'Unknown' }}</td>
                                    <td class="px-6 py-4">
                                        @if($refund->invoice)
                                            <a href="{{ route('admin.invoices.show', $refund->invoice) }}" class="font-bold text-indigo-600 hover:text-indigo-500">{{ $refund->invoice->invoice_number ?? $refund->invoice->id }}</a>
                                        @else
                                            <span class="text-slate-500">Unknown</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right text-rose-700 font-bold">{{ \App\Helpers\CurrencyHelper::format(abs($refund->amount)) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-6 text-center text-slate-500">No provider-linked refunds recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
