<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminReportService;
use App\Services\ExportService;
use App\Services\GatewaySettlementImportService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ReportController extends Controller
{
    public function index(AdminReportService $reports)
    {
        return view('admin.reports.index', $reports->summary());
    }

    public function export(Request $request, AdminReportService $reports, ExportService $exporter)
    {
        $validated = $request->validate([
            'report' => ['required', 'in:mrr,aging,tax,settlement,ledger,ledger_reconciliation,provider_settlement,product_revenue,client_cohorts,tax_jurisdictions,orders'],
        ]);

        $report = $validated['report'];

        return $exporter->toCsv(
            $reports->exportRows($report),
            $reports->exportColumns($report),
            $report . '_report_' . date('Y-m-d')
        );
    }

    public function importSettlement(Request $request, GatewaySettlementImportService $importer)
    {
        $validated = $request->validate([
            'settlement_csv' => ['required', 'string'],
        ]);

        try {
            $records = $importer->import(
                $this->parseSettlementCsv($validated['settlement_csv']),
                $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['settlement_csv' => $e->getMessage()])->withInput();
        }

        return back()->with('status', "Imported {$records->count()} gateway settlement record(s).");
    }

    private function parseSettlementCsv(string $csv): array
    {
        $lines = collect(preg_split('/\r\n|\r|\n/', trim($csv)))
            ->filter(fn (string $line): bool => trim($line) !== '')
            ->values();

        if ($lines->count() < 2) {
            throw new InvalidArgumentException('Settlement CSV must include a header and at least one data row.');
        }

        $headers = array_map(
            fn (string $header): string => strtolower(trim($header)),
            str_getcsv($lines->shift()),
        );

        $required = ['gateway', 'provider_event_id', 'provider_transaction_id', 'type', 'amount', 'currency', 'settled_at'];
        $missing = array_values(array_diff($required, $headers));

        if ($missing !== []) {
            throw new InvalidArgumentException('Settlement CSV is missing columns: ' . implode(', ', $missing) . '.');
        }

        return $lines
            ->map(function (string $line) use ($headers): array {
                $values = str_getcsv($line);
                $row = [];

                foreach ($headers as $index => $header) {
                    $row[$header] = $values[$index] ?? '';
                }

                return $row;
            })
            ->all();
    }
}
