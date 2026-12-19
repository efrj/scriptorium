<?php

declare(strict_types=1);

namespace App\Entity;

final class Testament
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $namePt = '',
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            name: (string) ($data['name'] ?? ''),
            namePt: (string) ($data['name_pt'] ?? $data['name'] ?? ''),
        );
    }
}
