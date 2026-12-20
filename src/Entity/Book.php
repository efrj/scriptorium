<?php

declare(strict_types=1);

namespace App\Entity;

use App\I18n\BookTranslations;

final class Book
{
    public function __construct(
        public readonly int $id,
        public readonly int $testamentId,
        public readonly int $position,
        public readonly string $name,
        public readonly string $abbreviation,
        public readonly string $namePt = '',
        public readonly string $abbreviationPt = '',
        public readonly int $chaptersCount = 0,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            testamentId: (int) $data['testament_id'],
            position: (int) $data['position'],
            name: (string) ($data['name'] ?? ''),
            abbreviation: (string) ($data['abbreviation'] ?? ''),
            namePt: (string) ($data['name_pt'] ?? $data['name'] ?? ''),
            abbreviationPt: (string) ($data['abbreviation_pt'] ?? $data['abbreviation'] ?? ''),
            chaptersCount: (int) ($data['chapters_count'] ?? 0),
        );
    }

    /**
     * Canon group used for grouping in pickers: Old Testament (`ot`),
     * Deuterocanonical (`dc` — Old Testament books seeded after Malachi,
     * position 40+) or New Testament (`nt`).
     */
    public function canonGroup(): string
    {
        if ($this->testamentId === 2) {
            return 'nt';
        }
        return $this->position > 39 ? 'dc' : 'ot';
    }

    public function getDisplayName(string $lang = 'pt'): string
    {
        $base = self::baseLanguage($lang);
        if ($base === 'pt') {
            return $this->namePt ?: $this->name;
        }
        if ($base === 'en') {
            return $this->name ?: $this->namePt;
        }

        return BookTranslations::getName($this->id, $base) ?? ($this->namePt ?: $this->name);
    }

    public function getDisplayAbbreviation(string $lang = 'pt'): string
    {
        $base = self::baseLanguage($lang);
        if ($base === 'pt') {
            return $this->abbreviationPt ?: $this->abbreviation;
        }
        if ($base === 'en') {
            return $this->abbreviation ?: $this->abbreviationPt;
        }

        return BookTranslations::getAbbreviation($this->id, $base) ?? ($this->abbreviationPt ?: $this->abbreviation);
    }

    private static function baseLanguage(string $lang): string
    {
        $normalized = strtolower(trim(str_replace('_', '-', $lang)));
        if ($normalized === '') {
            return 'pt';
        }
        $dashPos = strpos($normalized, '-');

        return $dashPos === false ? $normalized : substr($normalized, 0, $dashPos);
    }

    /**
     * Canonical lowercase ASCII URL slug (unique across all 73 books).
     * Maps Portuguese "jó" (Job) to "job" so it never collides with "jo" (João).
     */
    public function getSlug(): string
    {
        $raw = mb_strtolower(trim($this->abbreviationPt !== '' ? $this->abbreviationPt : $this->abbreviation), 'UTF-8');
        if ($raw === 'jó') {
            return 'job';
        }

        return $raw;
    }
}
