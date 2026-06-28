<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Response;

class ExportService
{
    /**
     * Export a collection of models to CSV.
     */
    public function toCsv(Collection $items, array $columns, string $filename)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        $callback = function() use ($items, $columns) {
            $file = fopen('php://output', 'w');
            
            // Write Headers
            fputcsv($file, array_values($columns));

            // Write Data
            foreach ($items as $item) {
                $row = [];
                foreach (array_keys($columns) as $column) {
                    $row[] = data_get($item, $column);
                }
                fputcsv($file, $row);
            }
            
            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
