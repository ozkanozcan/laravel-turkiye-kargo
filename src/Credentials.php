<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

/**
 * The credentials of one carrier. Read from the environment but not used by any driver in 1.0.0: they are
 * placeholders for the drivers that come with carrier documentation. Dumps never show a value.
 */
final class Credentials
{
    public function __construct(
        public readonly ?string $username = null,
        public readonly ?string $password = null,
    ) {
    }

    /** Whether both values are set. */
    public function isComplete(): bool
    {
        return $this->username !== null && $this->password !== null;
    }

    public function __debugInfo(): array
    {
        return [
            'username' => $this->username === null ? null : '[redacted]',
            'password' => $this->password === null ? null : '[redacted]',
        ];
    }
}
