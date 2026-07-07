<?php

namespace App\Contracts;

use App\Models\Domain;

interface RegistrarProvider
{
    public function key();

    public function checkAvailability($domain);

    public function registerDomain(Domain $domain, $years = 1);

    public function transferDomain(Domain $domain, $eppCode, $years = 1);

    public function syncDomainInfo(Domain $domain);

    public function syncTransferStatus(Domain $domain);

    public function renewDomain(Domain $domain, $years = 1);
}
