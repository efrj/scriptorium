<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Book;
use App\Entity\Testament;
use App\Entity\Verse;
use App\Entity\Version;
use App\Search\TextNormalizer;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Driver\Pdo\AbstractPdoConnection;
use Yiisoft\Db\Expression\Expression;
use Yiisoft\Db\Query\Query;

final class BibleRepository implements BibleRepositoryInterface
{
    /** @var Version[]|null */
    private ?array $cachedVersions = null;

    /** @var Book[]|null */
    private ?array $cachedBooks = null;

    /** @var Testament[]|null */
    private ?array $cachedTestaments = null;

    public function __construct(
        private readonly ConnectionInterface $db,
    ) {
        // SQLite has no unaccent function; provide the same folding PHP-side.
        // Connections come from ConnectionFactory, whose Pdo\Sqlite instance
        // offers the non-deprecated createFunction() API.
        if ($db instanceof AbstractPdoConnection && $db->getDriverName() === 'sqlite') {
            $normalize = static fn(?string $value) => $value === null ? null : TextNormalizer::normalize($value);
            $pdo = $db->getActivePDO();
            if ($pdo instanceof \Pdo\Sqlite) {
                $pdo->createFunction('scriptorium_normalize', $normalize, 1);
            } else {
                $pdo->sqliteCreateFunction('scriptorium_normalize', $normalize, 1);
            }
        }
    }

    public function getVersions(): array
    {
        if ($this->cachedVersions !== null) {
            return $this->cachedVersions;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $this->query()
            ->select(['id', 'code', 'name', 'language'])
            ->from('versions')
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return $this->cachedVersions = array_map(static fn(array $row): Version => Version::fromArray($row), $rows);
    }

    public function getVersionById(int $id): ?Version
    {
        foreach ($this->getVersions() as $version) {
            if ($version->id === $id) {
                return $version;
            }
        }
        return null;
    }

    public function getVersionByCode(string $code): ?Version
    {
        foreach ($this->getVersions() as $version) {
            if (strcasecmp($version->code, $code) === 0) {
                return $version;
            }
        }
        return null;
    }

    public function getTestaments(): array
    {
        if ($this->cachedTestaments !== null) {
            return $this->cachedTestaments;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $this->query()
            ->select(['id', 'name', 'name_pt'])
            ->from('testaments')
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return $this->cachedTestaments = array_map(static fn(array $row): Testament => Testament::fromArray($row), $rows);
    }

    public function getBooks(): array
    {
        if ($this->cachedBooks !== null) {
            return $this->cachedBooks;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $this->query()
            ->select(['id', 'testament_id', 'position', 'name', 'abbreviation', 'name_pt', 'abbreviation_pt', 'chapters_count'])
            ->from('books')
            // Position restarts at 1 in the New Testament, so testament must sort first.
            ->orderBy(['testament_id' => SORT_ASC, 'position' => SORT_ASC])
            ->all();

        return $this->cachedBooks = array_map(static fn(array $row): Book => Book::fromArray($row), $rows);
    }

    public function getBookById(int $id): ?Book
    {
        foreach ($this->getBooks() as $book) {
            if ($book->id === $id) {
                return $book;
            }
        }
        return null;
    }

    public function getBookBySlug(string $slug): ?Book
    {
        $needle = mb_strtolower(trim($slug), 'UTF-8');
        if ($needle === '') {
            return null;
        }

        $books = $this->getBooks();

        foreach ($books as $book) {
            if ($book->getSlug() === $needle) {
                return $book;
            }
        }

        foreach ($books as $book) {
            if (mb_strtolower($book->abbreviationPt, 'UTF-8') === $needle) {
                return $book;
            }
        }

        foreach ($books as $book) {
            if (mb_strtolower($book->abbreviation, 'UTF-8') === $needle) {
                return $book;
            }
        }

        return null;
    }

    public function getFirstBookIdForVersion(int $versionId): ?int
    {
        $bookId = $this->query()
            ->select(['book_id'])
            ->from('verses')
            ->where(['version_id' => $versionId])
            ->orderBy(['book_id' => SORT_ASC])
            ->limit(1)
            ->scalar();

        return $bookId === null || $bookId === false ? null : (int) $bookId;
    }

    public function getChaptersCount(int $bookId, ?int $versionId = null): int
    {
        $query = $this->query()
            ->select([new Expression('MAX([[chapter]])')])
            ->from('verses')
            ->where(['book_id' => $bookId]);

        if ($versionId !== null) {
            $query->andWhere(['version_id' => $versionId]);
        }

        $maxChapter = $query->scalar();
        $maxChapter = $maxChapter === null || $maxChapter === false ? 0 : (int) $maxChapter;

        if ($versionId !== null) {
            return $maxChapter;
        }

        $book = $this->getBookById($bookId);
        return max($maxChapter, $book !== null ? $book->chaptersCount : 0, $maxChapter > 0 ? 0 : 1);
    }

    public function getVersesCount(int $versionId, int $bookId, int $chapter): int
    {
        return (int) $this->query()
            ->from('verses')
            ->where(['version_id' => $versionId, 'book_id' => $bookId, 'chapter' => $chapter])
            ->count();
    }

    public function getVerses(int $versionId, int $bookId, int $chapter): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->query()
            ->select(['id', 'version_id', 'book_id', 'chapter', 'verse', 'text'])
            ->from('verses')
            ->where(['version_id' => $versionId, 'book_id' => $bookId, 'chapter' => $chapter])
            ->orderBy(['verse' => SORT_ASC])
            ->all();

        return array_map(static fn(array $row): Verse => Verse::fromArray($row), $rows);
    }

    public function getVerse(int $versionId, int $bookId, int $chapter, int $verse): ?Verse
    {
        /** @var array<string, mixed>|null $row */
        $row = $this->query()
            ->select(['id', 'version_id', 'book_id', 'chapter', 'verse', 'text'])
            ->from('verses')
            ->where(['version_id' => $versionId, 'book_id' => $bookId, 'chapter' => $chapter, 'verse' => $verse])
            ->one();

        return $row !== null ? Verse::fromArray($row) : null;
    }

    public function compareChapter(array $versionIds, int $bookId, int $chapter): array
    {
        if ($versionIds === []) {
            return [];
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $this->query()
            ->select(['id', 'version_id', 'book_id', 'chapter', 'verse', 'text'])
            ->from('verses')
            ->where(['version_id' => array_values($versionIds), 'book_id' => $bookId, 'chapter' => $chapter])
            ->orderBy(['verse' => SORT_ASC, 'version_id' => SORT_ASC])
            ->all();

        $grouped = [];
        foreach ($rows as $row) {
            $verseObj = Verse::fromArray($row);
            // Duplicate source rows for the same verse: keep the first and
            // ignore later copies here; bible/audit reports them for fixing.
            $grouped[$verseObj->verse][$verseObj->versionId] ??= $verseObj;
        }

        foreach ($grouped as $verseNum => $vMap) {
            foreach ($versionIds as $vId) {
                $grouped[$verseNum][$vId] ??= null;
            }
        }

        ksort($grouped);
        return $grouped;
    }

    public function getColumnsVerses(array $columnsConfig): array
    {
        $result = [];
        foreach ($columnsConfig as $idx => $cfg) {
            $result[$idx] = $this->getVerses(
                (int) $cfg['versionId'],
                (int) $cfg['bookId'],
                (int) $cfg['chapter'],
            );
        }
        return $result;
    }

    public function search(int $versionId, string $query, int $limit = 50, int $offset = 0): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $this->searchQuery($versionId, $query)
            ->select(['id', 'version_id', 'book_id', 'chapter', 'verse', 'text'])
            ->orderBy(['book_id' => SORT_ASC, 'chapter' => SORT_ASC, 'verse' => SORT_ASC])
            ->limit(max(1, $limit))
            ->offset(max(0, $offset))
            ->all();

        $books = [];
        foreach ($this->getBooks() as $b) {
            $books[$b->id] = $b;
        }
        $version = $this->getVersionById($versionId) ?? new Version($versionId, 'UNKNOWN', 'Unknown', 'pt');

        $results = [];
        foreach ($rows as $row) {
            $verse = Verse::fromArray($row);
            $results[] = [
                'verse' => $verse,
                'book' => $books[$verse->bookId] ?? new Book($verse->bookId, 1, 1, 'Book ' . $verse->bookId, 'B' . $verse->bookId),
                'version' => $version,
            ];
        }

        return $results;
    }

    public function countSearch(int $versionId, string $query): int
    {
        $query = trim($query);
        if ($query === '') {
            return 0;
        }

        return (int) $this->searchQuery($versionId, $query)->count();
    }

    private function searchQuery(int $versionId, string $term): Query
    {
        // Accent- and case-insensitive matching on every driver; user
        // wildcards are escaped as literals.
        $escape = static fn(string $value): string => '%' . str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $value,
        ) . '%';

        $query = $this->query()
            ->from('verses')
            ->where(['version_id' => $versionId]);

        return match ($this->db->getDriverName()) {
            'sqlite' => $query->andWhere(
                new Expression("scriptorium_normalize([[text]]) LIKE :term ESCAPE '\\'"),
                [':term' => $escape(TextNormalizer::normalize($term))],
            ),
            'mysql' => $query->andWhere(
                new Expression("[[text]] LIKE :term COLLATE utf8mb4_unicode_ci ESCAPE '\\\\'"),
                [':term' => $escape($term)],
            ),
            default => $query->andWhere(
                new Expression("translate(lower([[text]]), :accentFrom, :accentTo) LIKE :term ESCAPE '\\'"),
                [
                    ':accentFrom' => TextNormalizer::postgresTranslateChars()[0],
                    ':accentTo' => TextNormalizer::postgresTranslateChars()[1],
                    ':term' => $escape(TextNormalizer::normalize($term)),
                ],
            ),
        };
    }

    private function query(): Query
    {
        return new Query($this->db);
    }
}
