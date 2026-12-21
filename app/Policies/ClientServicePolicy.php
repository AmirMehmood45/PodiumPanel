<?php

namespace App\Policies;

use App\Models\ClientService;
use App\Models\User;

class ClientServicePolicy
{
    public function manage(User $user, ClientService $service): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin', 'support-staff']);
    }
}
