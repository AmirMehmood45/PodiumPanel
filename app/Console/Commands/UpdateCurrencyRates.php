<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\Currency;
use Illuminate\Support\Facades\Http;

#[Signature('currency:update-rates')]
#[Description('Updates the live currency exchange rates and seeds missing currencies')]
class UpdateCurrencyRates extends Command
{
    public function handle()
    {
        $this->info('Fetching latest exchange rates...');

        $baseCurrency = Currency::where('is_default', true)->first();
        $baseCode = $baseCurrency ? $baseCurrency->code : 'USD';

        $response = Http::get("https://open.er-api.com/v6/latest/{$baseCode}");

        if ($response->successful()) {
            $rates = $response->json('rates');
            if ($rates) {
                foreach ($rates as $code => $rate) {
                    Currency::updateOrCreate(
                        ['code' => $code],
                        [
                            'rate' => $rate,
                            'prefix' => $this->getCurrencyPrefix($code)
                        ]
                    );
                }
                $this->info('All Currency rates updated and seeded successfully.');
            } else {
                $this->error('Failed to parse exchange rates.');
            }
        } else {
            $this->error('Failed to fetch exchange rates from API.');
        }
    }

    private function getCurrencyPrefix($code) {
        $prefixes = [
            'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'PKR' => 'Rs', 'INR' => '₹', 
            'JPY' => '¥', 'AUD' => 'A$', 'CAD' => 'C$', 'CHF' => 'CHF', 'CNY' => '¥'
        ];
        return $prefixes[$code] ?? $code . ' ';
    }
}
