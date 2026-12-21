<?php

namespace App\Services\Registrars;

use InvalidArgumentException;

class RegistrarRegistry
{
    public function providers(): array
    {
        return config('registrars.providers', []);
    }

    public function defaultKey(): string
    {
        return strtolower((string) config('registrars.default', 'namecheap'));
    }

    public function keys(): array
    {
        return array_keys($this->providers());
    }

    public function supports(string $key): bool
    {
        return array_key_exists(strtolower($key), $this->providers());
    }

    public function provider(string $key): array
    {
        $key = strtolower($key);

        if (! $this->supports($key)) {
            throw new InvalidArgumentException("Unsupported registrar provider [{$key}].");
        }

        return $this->providers()[$key];
    }

    public function driver(string $key): ?string
    {
        return $this->supports($key)
            ? ($this->providers()[strtolower($key)]['driver'] ?? null)
            : null;
    }
}
