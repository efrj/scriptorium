<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Db\ConnectionFactory;
use App\Repository\BibleRepository;
use App\Repository\BibleRepositoryInterface;
use PDO;
use PHPUnit\Framework\TestCase;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Driver\Pdo\AbstractPdoConnection;

final class BibleRepositoryTest extends TestCase
{
    private ConnectionInterface $connection;
    private PDO $pdo;
    private BibleRepositoryInterface $repo;

    protected function setUp(): void
    {
        $driver = strtolower((string) (getenv('TEST_DB_DRIVER') ?: 'sqlite'));

        $this->connection = ConnectionFactory::create([
            'driver' => $driver,
            'host' => (string) (getenv('TEST_DB_HOST') ?: '127.0.0.1'),
            'port' => (string) (getenv('TEST_DB_PORT') ?: ($driver === 'mysql' ? '3306' : '5432')),
            'database' => (string) (getenv('TEST_DB_NAME') ?: 'scriptorium_test'),
            'username' => (string) (getenv('TEST_DB_USER') ?: ($driver === 'mysql' ? 'root' : 'postgres')),
            'password' => (string) (getenv('TEST_DB_PASSWORD') ?: ''),
            'sqlitePath' => ':memory:',
            'allowSqliteFallback' => false,
        ]);
        self::assertInstanceOf(AbstractPdoConnection::class, $this->connection);

        // Seed through the same connection the repository reads from.
        $this->pdo = $this->connection->getActivePDO();
        $this->createSchema($driver);
        $this->seed();
        $this->repo = new BibleRepository($this->connection);
    }

    protected function tearDown(): void
    {
        $this->connection->close();
    }

    private function createSchema(string $driver): void
    {
        foreach (['verses', 'books', 'versions', 'testaments'] as $table) {
            $this->pdo->exec("DROP TABLE IF EXISTS {$table}");
        }

        $tableSuffix = $driver === 'mysql'
            ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            : '';

        $statements = [
            "CREATE TABLE testaments (
                id INTEGER PRIMARY KEY,
                name VARCHAR(50) NOT NULL,
                name_pt VARCHAR(50) NOT NULL
            ){$tableSuffix}",
            "CREATE TABLE books (
                id INTEGER PRIMARY KEY,
                testament_id INTEGER NOT NULL,
                position INTEGER NOT NULL,
                name VARCHAR(100) NOT NULL,
                abbreviation VARCHAR(10) NOT NULL,
                name_pt VARCHAR(100) NOT NULL,
                abbreviation_pt VARCHAR(10) NOT NULL,
                chapters_count INTEGER DEFAULT 0
            ){$tableSuffix}",
            "CREATE TABLE versions (
                id INTEGER PRIMARY KEY,
                code VARCHAR(20) NOT NULL,
                name VARCHAR(150) NOT NULL,
                language VARCHAR(10) NOT NULL
            ){$tableSuffix}",
            "CREATE TABLE verses (
                id INTEGER PRIMARY KEY,
                version_id INTEGER NOT NULL,
                book_id INTEGER NOT NULL,
                chapter INTEGER NOT NULL,
                verse INTEGER NOT NULL,
                text TEXT NOT NULL,
                UNIQUE (version_id, book_id, chapter, verse)
            ){$tableSuffix}",
        ];

        foreach ($statements as $sql) {
            $this->pdo->exec($sql);
        }
    }

    private function seed(): void
    {
        $this->pdo->exec("INSERT INTO testaments VALUES (1,'Old','Antigo'),(2,'New','Novo')");
        // NT restarts position at 1, like production data.
        $this->pdo->exec(
            "INSERT INTO books VALUES
             (1,1,1,'Genesis','Gen','Gênesis','gn',2),
             (2,1,2,'Exodus','Exo','Êxodo','ex',1),
             (3,2,1,'Matthew','Mat','Mateus','mt',1),
             (4,2,2,'Mark','Mar','Marcos','mc',1)",
        );
        $this->pdo->exec("INSERT INTO versions VALUES (1,'AAA','Version A','pt'),(2,'BBB','Version B','en')");

        $verses = [
            // Genesis: version A has 2 chapters, version B only chapter 1 (versification differs).
            [1, 1, 1, 1, 1, 'No princípio Deus criou'],
            [2, 1, 1, 1, 2, 'Amor e fé'],
            [3, 1, 1, 2, 1, 'Segundo capítulo A'],
            [4, 2, 1, 1, 1, 'In the beginning'],
            // Search fixtures: literal percent sign must not act as wildcard.
            [5, 1, 2, 1, 1, 'Cem 100% amor'],
            [6, 1, 2, 1, 2, 'Mil 1000 amor'],
            [7, 1, 2, 1, 3, 'AMOR maiúsculo'],
        ];
        $stmt = $this->pdo->prepare('INSERT INTO verses (id, version_id, book_id, chapter, verse, text) VALUES (?,?,?,?,?,?)');
        foreach ($verses as $v) {
            $stmt->execute($v);
        }
    }

    public function testBooksAreOrderedByTestamentThenPosition(): void
    {
        $names = array_map(static fn($b) => $b->namePt, $this->repo->getBooks());
        self::assertSame(['Gênesis', 'Êxodo', 'Mateus', 'Marcos'], $names);
    }

    public function testChaptersCountDependsOnVersion(): void
    {
        self::assertSame(2, $this->repo->getChaptersCount(1, 1), 'Version A has Genesis chapter 2');
        self::assertSame(1, $this->repo->getChaptersCount(1, 2), 'Version B has only Genesis chapter 1');
    }

    public function testSearchTreatsPercentAsLiteral(): void
    {
        $results = $this->repo->search(1, '100%');
        self::assertCount(1, $results);
        self::assertSame('Cem 100% amor', $results[0]['verse']->text);
    }

    public function testSearchIsCaseInsensitive(): void
    {
        $texts = array_map(static fn(array $r) => $r['verse']->text, $this->repo->search(1, 'amor'));
        self::assertContains('AMOR maiúsculo', $texts);
        self::assertContains('Amor e fé', $texts);
    }

    public function testSearchSupportsTotalCountAndPagination(): void
    {
        self::assertSame(4, $this->repo->countSearch(1, 'amor'));

        $page1 = $this->repo->search(1, 'amor', 2, 0);
        $page2 = $this->repo->search(1, 'amor', 2, 2);
        self::assertCount(2, $page1);
        self::assertCount(2, $page2);
        self::assertNotSame($page1[0]['verse']->id, $page2[0]['verse']->id);
    }

    public function testSearchIsAccentInsensitive(): void
    {
        $texts = array_map(static fn(array $r) => $r['verse']->text, $this->repo->search(1, 'principio'));
        self::assertContains('No princípio Deus criou', $texts);

        $accented = array_map(static fn(array $r) => $r['verse']->text, $this->repo->search(1, 'PRINCÍPIO'));
        self::assertSame($texts, $accented);
        self::assertSame(count($texts), $this->repo->countSearch(1, 'principio'));
    }

    public function testSearchEmptyQueryReturnsNoResults(): void
    {
        self::assertSame([], $this->repo->search(1, '   '));
        self::assertSame(0, $this->repo->countSearch(1, ''));
    }

    public function testGetVersesReturnsChapterInOrder(): void
    {
        $verses = $this->repo->getVerses(1, 1, 1);
        self::assertSame([1, 2], array_map(static fn($v) => $v->verse, $verses));
    }

    public function testCompareChapterGroupsByVerseWithNullForMissing(): void
    {
        $compared = $this->repo->compareChapter([1, 2], 1, 1);
        self::assertArrayHasKey(1, $compared);
        self::assertSame('No princípio Deus criou', $compared[1][1]?->text);
        self::assertSame('In the beginning', $compared[1][2]?->text);
        self::assertNull($compared[2][2], 'Version B has no verse 2');
    }
}
