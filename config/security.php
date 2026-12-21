<?php

return [
    'headers' => [
        'hsts' => env('SECURITY_HSTS', 'max-age=31536000; includeSubDomains'),
        'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'permissions_policy' => env('SECURITY_PERMISSIONS_POLICY', 'camera=(), microphone=(), geolocation=(), payment=()'),
        'content_security_policy' => env(
            'SECURITY_CSP',
            "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net; img-src 'self' data:; connect-src 'self' wss:; frame-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests;"
        ),
        'content_security_policy_reviewed' => (bool) env('SECURITY_CSP_REVIEWED', false),
    ],
];
