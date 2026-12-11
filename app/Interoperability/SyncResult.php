<?php

namespace App\Interoperability;

/** Resultado de un intento de sincronización. */
final class SyncResult
{
    public function __construct(
        public readonly bool $sent,
        public readonly string $message,
        public readonly array $errors = [],
    ) {}

    public static function blocked(string $reason): self
    {
        return new self(false, $reason);
    }
}
