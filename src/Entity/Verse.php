<?php

declare(strict_types=1);

namespace App\Entity;

final class Verse
{
    public function __construct(
        public readonly int $id,
        public readonly int $versionId,
        public readonly int $bookId,
        public readonly int $chapter,
        public readonly int $verse,
        public readonly string $text,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $rawText = (string) $data['text'];
        // Legacy rows may store HTML entities; decode only actual entity
        // sequences so a plain ampersand in the text is left untouched.
        if (preg_match('/&(?:#\d+|#x[0-9a-fA-F]+|[a-zA-Z][a-zA-Z0-9]+);/', $rawText) === 1) {
            $rawText = html_entity_decode($rawText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return new self(
            id: (int) $data['id'],
            versionId: (int) $data['version_id'],
            bookId: (int) $data['book_id'],
            chapter: (int) $data['chapter'],
            verse: (int) $data['verse'],
            text: $rawText,
        );
    }
}
