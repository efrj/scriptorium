<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Book;
use App\Entity\Testament;
use App\Entity\Verse;
use App\Entity\Version;

interface BibleRepositoryInterface
{
    /** @return Version[] */
    public function getVersions(): array;

    public function getVersionById(int $id): ?Version;

    public function getVersionByCode(string $code): ?Version;

    /** @return Testament[] */
    public function getTestaments(): array;

    /**
     * Books ordered by testament, then by position within the testament.
     *
     * @return Book[]
     */
    public function getBooks(): array;

    public function getBookById(int $id): ?Book;

    public function getBookBySlug(string $slug): ?Book;

    public function getFirstBookIdForVersion(int $versionId): ?int;

    /**
     * Number of chapters of a book. When $versionId is given, the count is
     * derived from the verses of that version (versification differs between
     * translations); otherwise the canonical count of the book is used,
     * raised to the highest chapter present in any version.
     */
    public function getChaptersCount(int $bookId, ?int $versionId = null): int;

    public function getVersesCount(int $versionId, int $bookId, int $chapter): int;

    /** @return Verse[] */
    public function getVerses(int $versionId, int $bookId, int $chapter): array;

    public function getVerse(int $versionId, int $bookId, int $chapter, int $verse): ?Verse;

    /**
     * Chapter grouped by verse number across versions; missing translations are null.
     *
     * @param int[] $versionIds
     * @return array<int, array<int, Verse|null>>
     */
    public function compareChapter(array $versionIds, int $bookId, int $chapter): array;

    /**
     * Verses of each requested column, keyed by the column index.
     *
     * @param array<int, array{versionId: int, bookId: int, chapter: int}> $columnsConfig
     * @return array<int, Verse[]>
     */
    public function getColumnsVerses(array $columnsConfig): array;

    /**
     * Accent- and case-insensitive substring search ("principio" finds
     * "princípio"). LIKE wildcards in $query are escaped.
     *
     * @return array<int, array{verse: Verse, book: Book, version: Version}>
     */
    public function search(int $versionId, string $query, int $limit = 50, int $offset = 0): array;

    public function countSearch(int $versionId, string $query): int;
}
