<?php

namespace App\Services;

use Stripe\Checkout\Session;
use Stripe\Stripe;

class StripeCheckoutSessionService
{
    public function create(array $parameters, ?string $secret = null): object
    {
        $this->setApiKey($secret);

        return Session::create($parameters);
    }

    public function retrieve(string $sessionId, ?string $secret = null): object
    {
        $this->setApiKey($secret);

        return Session::retrieve($sessionId);
    }

    private function setApiKey(?string $secret): void
    {
        if (filled($secret)) {
            Stripe::setApiKey($secret);
        }
    }
}
