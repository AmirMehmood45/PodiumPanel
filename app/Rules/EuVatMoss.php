<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EuVatMoss implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = strtoupper(str_replace([' ', '-', '.'], '', $value));

        $countryCode = substr($value, 0, 2);
        $vatNumber = substr($value, 2);

        $euCountries = [
            'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'EL', 'ES',
            'FI', 'FR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT',
            'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK', 'XI'
        ];

        if (!in_array($countryCode, $euCountries)) {
            $fail('The :attribute is not a valid EU VAT number format.');
            return;
        }

        try {
            $response = Http::timeout(5)->post('https://ec.europa.eu/taxation_customs/vies/rest-api/ms/' . $countryCode . '/vat/' . $vatNumber);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['isValid']) && $data['isValid'] === false) {
                    $fail('The :attribute is not a valid or active EU VAT number according to VIES.');
                }
            } else {
                // VIES API is down or returned error, we might choose to let it pass or fail
                // For now, if we can't verify, we log and allow or strictly fail. We will strictly fail if we want to be safe, but usually it's better to pass if VIES is down and format is okay.
                // We will just return if not successful to not block checkout when VIES is down.
            }
        } catch (\Exception $e) {
            // VIES is unreliable, don't block validation if network error
        }
    }
}
