<?php

use App\Services\DomainRegistrationService;
use App\Services\Registrars\ManualRegistrarProvider;

return [
    'default' => env('DEFAULT_REGISTRAR', 'namecheap'),

    'providers' => [
        'namecheap' => [
            'driver' => 'namecheap',
            'service' => DomainRegistrationService::class,
            'sandbox_supported' => true,
            'write_operations' => [
                'register',
                'transfer',
                'renew',
                'nameservers',
                'dns',
                'contacts',
                'privacy',
                'lock',
            ],
        ],
        'manual' => [
            'driver' => 'manual',
            'service' => ManualRegistrarProvider::class,
            'sandbox_supported' => false,
            'write_operations' => [],
        ],
    ],
];
