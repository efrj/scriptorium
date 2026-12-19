<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Db\ConnectionFactory;
use App\Repository\BibleRepository;
use App\Repository\BibleRepositoryInterface;
use PDO;
use PHPUnit\Framework\TestCase;
use Yiisoft\Db\Driver\Pdo\AbstractPdoConnection;

final class BibleRepositoryTest extends TestCase
{
    private PDO $pdo;
    private BibleRepositoryInterface $repo;

    protected function setUp(): void
    {
        $connection = ConnectionFactory::create([
            'driver' => 'sqlite',
            'host' => '',
            'port' => '',
            'database' => '',
            'username' => '',
            'password' => '',
            'sqlitePath' => ':memory:',
        ]);
        self::assertInstanceOf(AbstractPdoConnection::class, $connection);

        // Seed through the same in-memory connection the repository reads from.
        $this->pdo = $connection->getActivePDO();
        $this->createSchema();
        $this->seed();
        $this->repo = new BibleRepository($connection);
    }

    private function createSchema(): void
    {
        $this->pdo->exec(
            'CREATE TABLE testaments (id INTEGER PRIMARY KEY, name VARCHAR(50) NOT NULL, name_pt VARCHAR(50) NOT NULL);
             CREATE TABLE books (id INTEGER PRIMARY KEY, testament_id INTEGER NOT NULL, position INTEGER NOT NULL,
                 name VARCHAR(100) NOT NULL, abbreviation VARCHAR(10) NOT NULL, name_pt VARCHAR(100) NOT NULL,
                 abbreviation_pt VARCHAR(10) NOT NULL, chapters_count INTEGER DEFAULT 0);
             CREATE TABLE versions (id INTEGER PRIMARY KEY, code VARCHAR(20) NOT NULL, name VARCHAR(150) NOT NULL, language VARCHAR(10) NOT NULL);
             CREATE TABLE verses (id INTEGER PRIMARY KEY, version_id INTEGER NOT NULL, book_id INTEGER NOT NULL,
                 chapter INTEGER NOT NULL, verse INTEGER NOT NULL, text TEXT NOT NULL);',
        );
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
