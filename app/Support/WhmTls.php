<?php

namespace App\Support;

class WhmTls
{
    /**
     * Guzzle TLS options for WHM API calls.
     */
    public static function httpOptions(): array
    {
        $caBundle = config('services.whm.ca_bundle');

        if (is_string($caBundle) && trim($caBundle) !== '') {
            return ['verify' => $caBundle];
        }

        return ['verify' => true];
    }
}
