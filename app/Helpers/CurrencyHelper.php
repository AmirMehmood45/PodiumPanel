<?php

namespace App\Helpers;

use App\Models\Currency;

class CurrencyHelper
{
    public static function format($amount)
    {
        $currency = self::current();

        if (!$currency) {
            $symbol = \App\Models\Setting::where('key', 'currency_symbol')->value('value') ?? '$';
            return $symbol . number_format($amount, 2);
        }

        $convertedAmount = $amount * $currency['rate'];
        $formattedAmount = number_format($convertedAmount, 2);

        return $currency['prefix'] . $formattedAmount . $currency['suffix'];
    }

    public static function current()
    {
        $defaultCurrency = \App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD';
        $code = session('currency_code', $defaultCurrency);
        return \Illuminate\Support\Facades\Cache::rememberForever("currency_{$code}", function () use ($code) {
            $currency = Currency::where('code', $code)->first() ?? Currency::where('is_default', true)->first();
            return $currency ? $currency->toArray() : null;
        });
    }

    public static function getSymbol()
    {
        $currency = self::current();
        if (!$currency) {
            return \App\Models\Setting::where('key', 'currency_symbol')->value('value') ?? '$';
        }
        return $currency['prefix'] ?? $currency['suffix'] ?? '$';
    }
}
