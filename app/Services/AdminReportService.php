<?php

namespace App\Services;

use App\Models\AccountingLedgerEntry;
use App\Models\ClientService;
use App\Models\GatewaySettlementRecord;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AdminReportService
{
    private const SETTLED_TRANSACTION_STATUSES = ['completed', 'success'];

    public function summary(?Carbon $now = null): array
    {
        $now ??= now();

        return [
            'incomeThisMonth' => $this->paidInvoiceTotalForMonth($now),
            'incomeLastMonth' => $this->paidInvoiceTotalForMonth($now->copy()->subMonth()),
            'newClientsThisMonth' => User::whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])->count(),
            'ticketsThisMonth' => Ticket::whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])->count(),
            'monthlyIncome' => $this->monthlyIncome($now),
            'mrrSummary' => $this->mrrSummary($now),
            'agingBuckets' => $this->agingBuckets($now),
            'taxSummary' => $this->taxSummary($now),
            'productRevenueSummary' => $this->productRevenueSummary($now),
            'clientCohortSummary' => $this->clientCohortSummary($now),
            'taxJurisdictionSummary' => $this->taxJurisdictionSummary($now),
            'orderOperationsSummary' => $this->orderOperationsSummary($now),
            'gatewaySettlementSummary' => $this->gatewaySettlementSummary(),
            'ledgerReconciliationSummary' => $this->ledgerReconciliationSummary(),
            'providerSettlementReconciliationSummary' => $this->providerSettlementReconciliationSummary(),
            'recentProviderRefunds' => $this->recentProviderRefunds(),
        ];
    }

    public function exportRows(string $report, ?Carbon $now = null): Collection
    {
        $now ??= now();

        return match ($report) {
            'mrr' => collect($this->mrrSummary($now))->map(fn ($value, $metric): array => [
                'metric' => $metric,
                'currency' => $metric === 'current_mrr' || $metric === 'lost_mrr_this_month' ? $this->defaultCurrency() : '',
                'value' => is_float($value) ? number_format($value, 2, '.', '') : $value,
                'count' => is_int($value) ? $value : '',
            ])->values(),
            'aging' => collect($this->agingBuckets($now))->map(fn (array $bucket): array => [
                'bucket' => $bucket['label'],
                'currency' => $this->defaultCurrency(),
                'count' => $bucket['count'],
                'balance' => number_format($bucket['balance'], 2, '.', ''),
            ])->values(),
            'tax' => $this->taxSummary($now)->map(fn ($row): array => [
                'currency' => $row->currency,
                'invoice_count' => (int) $row->invoice_count,
                'subtotal' => number_format((float) $row->subtotal, 2, '.', ''),
                'tax' => number_format((float) $row->tax, 2, '.', ''),
                'total' => number_format((float) $row->total, 2, '.', ''),
            ]),
            'settlement' => $this->gatewaySettlementSummary()->map(fn ($row): array => [
                'gateway' => $row->gateway,
                'currency' => $row->currency,
                'gross_payments' => number_format((float) $row->gross_payments, 2, '.', ''),
                'refunds' => number_format((float) $row->refunds, 2, '.', ''),
                'net_settled' => number_format((float) $row->net_settled, 2, '.', ''),
            ]),
            'ledger' => $this->ledgerExportRows(),
            'ledger_reconciliation' => $this->ledgerReconciliationSummary()->map(fn (array $row): array => [
                'gateway' => $row['gateway'],
                'currency' => $row['currency'],
                'transaction_net' => number_format($row['transaction_net'], 2, '.', ''),
                'ledger_net' => number_format($row['ledger_net'], 2, '.', ''),
                'variance' => number_format($row['variance'], 2, '.', ''),
            ]),
            'provider_settlement' => $this->providerSettlementExportRows(),
            'product_revenue' => $this->productRevenueSummary($now)->map(fn (array $row): array => [
                'product' => $row['product'],
                'type' => $row['type'],
                'currency' => $row['currency'],
                'invoice_count' => $row['invoice_count'],
                'line_items' => $row['line_items'],
                'subtotal' => number_format($row['subtotal'], 2, '.', ''),
                'tax' => number_format($row['tax'], 2, '.', ''),
                'total' => number_format($row['total'], 2, '.', ''),
            ]),
            'client_cohorts' => $this->clientCohortSummary($now)->map(fn (array $row): array => [
                'cohort' => $row['cohort'],
                'new_clients' => $row['new_clients'],
                'paying_clients' => $row['paying_clients'],
                'active_services' => $row['active_services'],
                'mrr' => number_format($row['mrr'], 2, '.', ''),
                'paid_revenue' => number_format($row['paid_revenue'], 2, '.', ''),
            ]),
            'tax_jurisdictions' => $this->taxJurisdictionSummary($now)->map(fn (array $row): array => [
                'country' => $row['country'],
                'state' => $row['state'],
                'currency' => $row['currency'],
                'invoice_count' => $row['invoice_count'],
                'subtotal' => number_format($row['subtotal'], 2, '.', ''),
                'tax' => number_format($row['tax'], 2, '.', ''),
                'total' => number_format($row['total'], 2, '.', ''),
                'effective_tax_rate' => number_format($row['effective_tax_rate'], 2, '.', ''),
            ]),
            'orders' => $this->orderOperationsSummary($now)->map(fn (array $row): array => [
                'status' => $row['status'],
                'orders' => $row['orders'],
                'invoice_linked_orders' => $row['invoice_linked_orders'],
                'service_linked_orders' => $row['service_linked_orders'],
                'total_amount' => number_format($row['total_amount'], 2, '.', ''),
            ]),
        };
    }

    public function exportColumns(string $report): array
    {
        return match ($report) {
            'mrr' => [
                'metric' => 'Metric',
                'currency' => 'Currency',
                'value' => 'Value',
                'count' => 'Count',
            ],
            'aging' => [
                'bucket' => 'Bucket',
                'currency' => 'Currency',
                'count' => 'Invoice Count',
                'balance' => 'Balance',
            ],
            'tax' => [
                'currency' => 'Currency',
                'invoice_count' => 'Invoice Count',
                'subtotal' => 'Subtotal',
                'tax' => 'Tax',
                'total' => 'Total',
            ],
            'settlement' => [
                'gateway' => 'Gateway',
                'currency' => 'Currency',
                'gross_payments' => 'Gross Payments',
                'refunds' => 'Refunds',
                'net_settled' => 'Net Settled',
            ],
            'ledger' => [
                'ledger_date' => 'Ledger Date',
                'entry_uuid' => 'Entry UUID',
                'invoice' => 'Invoice',
                'source' => 'Source',
                'event' => 'Event',
                'account' => 'Account',
                'debit' => 'Debit',
                'credit' => 'Credit',
                'currency' => 'Currency',
                'description' => 'Description',
            ],
            'ledger_reconciliation' => [
                'gateway' => 'Gateway',
                'currency' => 'Currency',
                'transaction_net' => 'Transaction Net',
                'ledger_net' => 'Ledger Net',
                'variance' => 'Variance',
            ],
            'provider_settlement' => [
                'gateway' => 'Gateway',
                'provider_event_id' => 'Provider Event ID',
                'provider_transaction_id' => 'Provider Transaction ID',
                'type' => 'Type',
                'currency' => 'Currency',
                'provider_amount' => 'Provider Amount',
                'local_amount' => 'Local Amount',
                'variance' => 'Variance',
                'status' => 'Status',
                'settled_at' => 'Settled At',
            ],
            'product_revenue' => [
                'product' => 'Product',
                'type' => 'Type',
                'currency' => 'Currency',
                'invoice_count' => 'Invoice Count',
                'line_items' => 'Line Items',
                'subtotal' => 'Subtotal',
                'tax' => 'Tax',
                'total' => 'Total',
            ],
            'client_cohorts' => [
                'cohort' => 'Cohort',
                'new_clients' => 'New Clients',
                'paying_clients' => 'Paying Clients',
                'active_services' => 'Active Services',
                'mrr' => 'MRR',
                'paid_revenue' => 'Paid Revenue',
            ],
            'tax_jurisdictions' => [
                'country' => 'Country',
                'state' => 'State',
                'currency' => 'Currency',
                'invoice_count' => 'Invoice Count',
                'subtotal' => 'Subtotal',
                'tax' => 'Tax',
                'total' => 'Total',
                'effective_tax_rate' => 'Effective Tax Rate',
            ],
            'orders' => [
                'status' => 'Status',
                'orders' => 'Orders',
                'invoice_linked_orders' => 'Invoice Linked Orders',
                'service_linked_orders' => 'Service Linked Orders',
                'total_amount' => 'Total Amount',
            ],
        };
    }

    private function paidInvoiceTotalForMonth(Carbon $month): float
    {
        return round((float) Invoice::where('status', 'paid')
            ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->sum('total'), 2);
    }

    private function monthlyIncome(Carbon $now): array
    {
        $monthlyIncome = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $monthlyIncome[$month->format('M Y')] = $this->paidInvoiceTotalForMonth($month);
        }

        return $monthlyIncome;
    }

    private function mrrSummary(Carbon $now): array
    {
        $billableServices = ClientService::query()
            ->whereIn('status', ['active', 'suspended'])
            ->get();

        $churnedServices = ClientService::query()
            ->whereIn('status', ['cancelled', 'terminated'])
            ->whereBetween('updated_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->get();

        return [
            'current_mrr' => $this->money($billableServices->sum(fn (ClientService $service): float => $this->monthlyRecurringValue($service))),
            'billable_services' => $billableServices->count(),
            'active_services' => $billableServices->where('status', 'active')->count(),
            'suspended_services' => $billableServices->where('status', 'suspended')->count(),
            'churned_services_this_month' => $churnedServices->count(),
            'lost_mrr_this_month' => $this->money($churnedServices->sum(fn (ClientService $service): float => $this->monthlyRecurringValue($service))),
        ];
    }

    private function agingBuckets(Carbon $now): array
    {
        $buckets = [
            'current' => ['label' => 'Current', 'count' => 0, 'balance' => 0.0],
            '1_30' => ['label' => '1-30 days', 'count' => 0, 'balance' => 0.0],
            '31_60' => ['label' => '31-60 days', 'count' => 0, 'balance' => 0.0],
            '61_90' => ['label' => '61-90 days', 'count' => 0, 'balance' => 0.0],
            '90_plus' => ['label' => '90+ days', 'count' => 0, 'balance' => 0.0],
        ];

        Invoice::with('transactions')
            ->whereIn('status', ['draft', 'unpaid'])
            ->get()
            ->each(function (Invoice $invoice) use (&$buckets, $now): void {
                $balance = $invoice->balanceDue();

                if ($balance <= 0.0) {
                    return;
                }

                $daysPastDue = Carbon::parse($invoice->due_date)->startOfDay()->diffInDays($now->copy()->startOfDay(), false);
                $bucket = match (true) {
                    $daysPastDue <= 0 => 'current',
                    $daysPastDue <= 30 => '1_30',
                    $daysPastDue <= 60 => '31_60',
                    $daysPastDue <= 90 => '61_90',
                    default => '90_plus',
                };

                $buckets[$bucket]['count']++;
                $buckets[$bucket]['balance'] = $this->money($buckets[$bucket]['balance'] + $balance);
            });

        return $buckets;
    }

    private function taxSummary(Carbon $now): Collection
    {
        return Invoice::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->select('currency')
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('SUM(subtotal) as subtotal')
            ->selectRaw('SUM(tax) as tax')
            ->selectRaw('SUM(total) as total')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();
    }

    private function productRevenueSummary(Carbon $now): Collection
    {
        return InvoiceItem::with(['invoice', 'service.product'])
            ->whereHas('invoice', fn ($query) => $query
                ->where('status', 'paid')
                ->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()]))
            ->get()
            ->groupBy(function (InvoiceItem $item): string {
                $product = $item->service?->product;

                return implode('|', [
                    $product?->id ?? 'unassigned',
                    $product?->name ?? 'Unassigned invoice items',
                    $product?->type ?? 'unassigned',
                    $item->invoice?->currency ?? $this->defaultCurrency(),
                ]);
            })
            ->map(function (Collection $items, string $key): array {
                [, $productName, $type, $currency] = explode('|', $key, 4);
                $subtotal = $this->money($items->sum(fn (InvoiceItem $item): float => (float) $item->amount));
                $tax = $this->money($items->sum(fn (InvoiceItem $item): float => (float) $item->tax));

                return [
                    'product' => $productName,
                    'type' => $type,
                    'currency' => $currency,
                    'invoice_count' => $items->pluck('invoice_id')->unique()->count(),
                    'line_items' => $items->count(),
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'total' => $this->money($subtotal + $tax),
                ];
            })
            ->sortByDesc('total')
            ->values();
    }

    private function clientCohortSummary(Carbon $now): Collection
    {
        $cohortStart = $now->copy()->startOfMonth()->subMonths(5);
        $clients = User::with(['invoices', 'services.product'])
            ->where('created_at', '>=', $cohortStart)
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('name', ['super-admin', 'admin', 'support', 'billing', 'sales']))
            ->get()
            ->groupBy(fn (User $user): string => Carbon::parse($user->created_at)->format('Y-m'));

        return collect(range(5, 0))
            ->map(function (int $monthsAgo) use ($now, $clients): array {
                $month = $now->copy()->startOfMonth()->subMonths($monthsAgo);
                $cohortClients = $clients->get($month->format('Y-m'), collect());
                $paidInvoices = $cohortClients
                    ->flatMap(fn (User $user) => $user->invoices)
                    ->filter(fn (Invoice $invoice): bool => $invoice->status === 'paid');
                $payingClientIds = $paidInvoices->pluck('user_id')->unique();
                $activeServices = $cohortClients
                    ->flatMap(fn (User $user) => $user->services)
                    ->where('status', 'active');

                return [
                    'cohort' => $month->format('M Y'),
                    'new_clients' => $cohortClients->count(),
                    'paying_clients' => $payingClientIds->count(),
                    'active_services' => $activeServices->count(),
                    'mrr' => $this->money($activeServices->sum(fn (ClientService $service): float => $this->monthlyRecurringValue($service))),
                    'paid_revenue' => $this->money($paidInvoices->sum(fn (Invoice $invoice): float => (float) $invoice->total)),
                ];
            });
    }

    private function taxJurisdictionSummary(Carbon $now): Collection
    {
        return Invoice::with('user')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->get()
            ->groupBy(fn (Invoice $invoice): string => implode('|', [
                $invoice->user?->country ?: 'UN',
                $invoice->user?->state ?: 'Unspecified',
                $invoice->currency,
            ]))
            ->map(function (Collection $invoices, string $key): array {
                [$country, $state, $currency] = explode('|', $key, 3);
                $subtotal = $this->money($invoices->sum(fn (Invoice $invoice): float => (float) $invoice->subtotal));
                $tax = $this->money($invoices->sum(fn (Invoice $invoice): float => (float) $invoice->tax));
                $total = $this->money($invoices->sum(fn (Invoice $invoice): float => (float) $invoice->total));

                return [
                    'country' => $country,
                    'state' => $state,
                    'currency' => $currency,
                    'invoice_count' => $invoices->count(),
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'total' => $total,
                    'effective_tax_rate' => $subtotal > 0 ? $this->money(($tax / $subtotal) * 100) : 0.0,
                ];
            })
            ->sortBy([['country', 'asc'], ['state', 'asc'], ['currency', 'asc']])
            ->values();
    }

    private function orderOperationsSummary(Carbon $now): Collection
    {
        $rows = Order::query()
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->select('status')
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('SUM(total_amount) as total_amount')
            ->selectRaw('SUM(CASE WHEN invoice_id IS NOT NULL THEN 1 ELSE 0 END) as invoice_linked_orders')
            ->selectRaw('SUM(CASE WHEN client_service_id IS NOT NULL THEN 1 ELSE 0 END) as service_linked_orders')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return collect([
            Order::STATUS_PENDING_REVIEW,
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_PENDING_SETUP,
            Order::STATUS_ACTIVE,
            Order::STATUS_CANCELLED,
        ])->map(function (string $status) use ($rows): array {
            $row = $rows->get($status);

            return [
                'status' => $status,
                'orders' => (int) ($row->orders ?? 0),
                'invoice_linked_orders' => (int) ($row->invoice_linked_orders ?? 0),
                'service_linked_orders' => (int) ($row->service_linked_orders ?? 0),
                'total_amount' => $this->money((float) ($row->total_amount ?? 0)),
            ];
        });
    }

    private function gatewaySettlementSummary(): Collection
    {
        return Transaction::query()
            ->whereIn('status', self::SETTLED_TRANSACTION_STATUSES)
            ->select('gateway', 'currency')
            ->selectRaw('SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as gross_payments')
            ->selectRaw('SUM(CASE WHEN amount < 0 THEN ABS(amount) ELSE 0 END) as refunds')
            ->selectRaw('SUM(amount) as net_settled')
            ->groupBy('gateway', 'currency')
            ->orderBy('gateway')
            ->get();
    }

    private function ledgerReconciliationSummary(): Collection
    {
        $transactionRows = Transaction::query()
            ->whereIn('status', self::SETTLED_TRANSACTION_STATUSES)
            ->select('gateway', 'currency')
            ->selectRaw('SUM(amount) as transaction_net')
            ->groupBy('gateway', 'currency')
            ->get()
            ->keyBy(fn ($row): string => $row->gateway . '|' . $row->currency);

        $ledgerRows = AccountingLedgerEntry::query()
            ->whereNotNull('transaction_id')
            ->where('account', 'like', 'asset:gateway:%')
            ->selectRaw("REPLACE(account, 'asset:gateway:', '') as gateway, currency, SUM(debit - credit) as ledger_net")
            ->groupBy('gateway', 'currency')
            ->get()
            ->keyBy(fn ($row): string => $row->gateway . '|' . $row->currency);

        return $transactionRows->keys()
            ->merge($ledgerRows->keys())
            ->unique()
            ->sort()
            ->map(function (string $key) use ($transactionRows, $ledgerRows): array {
                [$gateway, $currency] = explode('|', $key, 2);
                $transactionNet = $this->money((float) ($transactionRows->get($key)->transaction_net ?? 0));
                $ledgerNet = $this->money((float) ($ledgerRows->get($key)->ledger_net ?? 0));

                return [
                    'gateway' => $gateway,
                    'currency' => $currency,
                    'transaction_net' => $transactionNet,
                    'ledger_net' => $ledgerNet,
                    'variance' => $this->money($transactionNet - $ledgerNet),
                ];
            })
            ->values();
    }

    private function providerSettlementReconciliationSummary(): Collection
    {
        return GatewaySettlementRecord::query()
            ->select('gateway', 'currency', 'reconciliation_status')
            ->selectRaw('COUNT(*) as records')
            ->selectRaw('SUM(amount) as provider_net')
            ->selectRaw('SUM(COALESCE(local_amount, 0)) as local_net')
            ->selectRaw('SUM(variance) as variance')
            ->groupBy('gateway', 'currency', 'reconciliation_status')
            ->orderBy('gateway')
            ->orderBy('currency')
            ->orderBy('reconciliation_status')
            ->get()
            ->map(fn ($row): array => [
                'gateway' => $row->gateway,
                'currency' => $row->currency,
                'status' => $row->reconciliation_status,
                'records' => (int) $row->records,
                'provider_net' => $this->money((float) $row->provider_net),
                'local_net' => $this->money((float) $row->local_net),
                'variance' => $this->money((float) $row->variance),
            ]);
    }

    private function ledgerExportRows(): Collection
    {
        return AccountingLedgerEntry::with(['invoice'])
            ->orderBy('ledger_date')
            ->orderBy('id')
            ->get()
            ->map(fn (AccountingLedgerEntry $entry): array => [
                'ledger_date' => optional($entry->ledger_date)->toDateTimeString(),
                'entry_uuid' => $entry->entry_uuid,
                'invoice' => $entry->invoice?->invoice_number ?? $entry->invoice_id,
                'source' => class_basename($entry->source_type) . ':' . $entry->source_id,
                'event' => $entry->event,
                'account' => $entry->account,
                'debit' => number_format((float) $entry->debit, 2, '.', ''),
                'credit' => number_format((float) $entry->credit, 2, '.', ''),
                'currency' => $entry->currency,
                'description' => $entry->description,
            ]);
    }

    private function providerSettlementExportRows(): Collection
    {
        return GatewaySettlementRecord::query()
            ->orderByDesc('settled_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (GatewaySettlementRecord $record): array => [
                'gateway' => $record->gateway,
                'provider_event_id' => $record->provider_event_id,
                'provider_transaction_id' => $record->provider_transaction_id,
                'type' => $record->type,
                'currency' => $record->currency,
                'provider_amount' => number_format((float) $record->amount, 2, '.', ''),
                'local_amount' => $record->local_amount === null ? '' : number_format((float) $record->local_amount, 2, '.', ''),
                'variance' => number_format((float) $record->variance, 2, '.', ''),
                'status' => $record->reconciliation_status,
                'settled_at' => optional($record->settled_at)->toDateTimeString(),
            ]);
    }

    private function recentProviderRefunds(): Collection
    {
        return Transaction::with(['invoice', 'refundedTransaction'])
            ->whereNotNull('refunded_transaction_id')
            ->whereIn('status', self::SETTLED_TRANSACTION_STATUSES)
            ->latest()
            ->take(10)
            ->get();
    }

    private function monthlyRecurringValue(ClientService $service): float
    {
        $amount = (float) $service->recurring_amount;

        return match ($service->billing_cycle) {
            'monthly' => $amount,
            'quarterly' => $amount / 3,
            'semiannually', 'semi-annually' => $amount / 6,
            'annually', 'yearly' => $amount / 12,
            'biennially' => $amount / 24,
            'triennially' => $amount / 36,
            default => 0.0,
        };
    }

    private function defaultCurrency(): string
    {
        return Setting::where('key', 'currency_code')->value('value') ?: 'USD';
    }

    private function money(float $value): float
    {
        return round($value, 2);
    }
}
