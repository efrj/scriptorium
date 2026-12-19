<?php

declare(strict_types=1);

namespace App\Command;

use PDO;
use PDOStatement;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Reports data-quality problems in the bible tables: duplicate verses,
 * orphan rows, empty texts and books whose canonical chapter count differs
 * from the highest chapter actually present (versification differences).
 *
 * Only exact copies (same version/book/chapter/verse AND same text) can be
 * removed automatically with --fix-identical-duplicates. Duplicates with
 * different texts are source-data errors and are only reported.
 */
final class AuditBibleCommand extends Command
{
    public function __construct(
        private readonly PDO $pdo,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('bible/audit')
            ->setDescription('Audits bible data quality (duplicates, orphans, chapter counts).')
            ->addOption('fix-identical-duplicates', null, InputOption::VALUE_NONE, 'Delete extra copies of verses duplicated with identical text (keeps the lowest id)')
            ->addOption('strict', null, InputOption::VALUE_NONE, 'Exit with failure when any issue is found (for CI)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Scriptorium - Bible Data Audit');

        foreach (['testaments', 'books', 'versions', 'verses'] as $table) {
            $io->writeln(sprintf(' %s: %d rows', $table, $this->scalarInt("SELECT COUNT(*) FROM $table")));
        }

        $issues = 0;

        [$identicalGroups, $identicalExtra] = $this->duplicateStats(identical: true);
        [$divergentGroups, $divergentExtra] = $this->duplicateStats(identical: false);

        $io->section('Duplicate verses (same version/book/chapter/verse)');
        $io->writeln(" Identical text:  $identicalGroups groups, $identicalExtra extra rows");
        $io->writeln(" Different text:  $divergentGroups groups, $divergentExtra extra rows (source-data errors, report only)");
        $issues += $identicalExtra + $divergentExtra;

        foreach ($this->duplicatesByVersion() as $row) {
            $io->writeln(sprintf('  - %s: %d duplicated verses', $row['code'], $row['c']));
        }

        if ($input->getOption('fix-identical-duplicates') && $identicalExtra > 0) {
            $deleted = $this->deleteIdenticalDuplicates();
            $io->success("Deleted $deleted identical duplicate rows.");
            $issues -= $deleted;
        } elseif ($identicalExtra > 0) {
            $io->note('Run with --fix-identical-duplicates to remove the identical copies.');
        }

        $io->section('Integrity');
        $orphanBooks = $this->scalarInt('SELECT COUNT(*) FROM verses WHERE book_id NOT IN (SELECT id FROM books)');
        $orphanVersions = $this->scalarInt('SELECT COUNT(*) FROM verses WHERE version_id NOT IN (SELECT id FROM versions)');
        $emptyTexts = $this->scalarInt("SELECT COUNT(*) FROM verses WHERE TRIM(text) = ''");
        $io->writeln(" Verses without book: $orphanBooks | without version: $orphanVersions | empty text: $emptyTexts");
        $issues += $orphanBooks + $orphanVersions + $emptyTexts;

        $io->section('Books where the highest present chapter exceeds chapters_count');
        $io->writeln(' (Expected for some versifications; the reader derives chapters per version.)');
        $rows = $this->queryStatement(
            'SELECT b.id, b.name_pt, b.chapters_count, (SELECT MAX(chapter) FROM verses v WHERE v.book_id = b.id) AS max_chapter
             FROM books b ORDER BY b.id',
        )->fetchAll(PDO::FETCH_ASSOC);
        $divergentBooks = 0;
        foreach ($rows as $row) {
            if ((int) $row['chapters_count'] !== (int) $row['max_chapter']) {
                $divergentBooks++;
                $io->writeln(sprintf('  - #%d %s: chapters_count=%d, max present=%d', $row['id'], $row['name_pt'], $row['chapters_count'], $row['max_chapter'] ?? 0));
            }
        }
        $io->writeln(" Total: $divergentBooks books");

        if ($issues > 0) {
            $io->warning("Audit finished with $issues issue(s).");
            return $input->getOption('strict') ? Command::FAILURE : Command::SUCCESS;
        }

        $io->success('Audit finished: no issues found.');
        return Command::SUCCESS;
    }

    /** @return array{0: int, 1: int} [groups, extra rows] */
    private function duplicateStats(bool $identical): array
    {
        $having = $identical
            ? 'HAVING COUNT(*) > 1 AND COUNT(DISTINCT text) = 1'
            : 'HAVING COUNT(*) > 1 AND COUNT(DISTINCT text) > 1';

        $row = $this->queryStatement(
            "SELECT COUNT(*) AS groups_count, COALESCE(SUM(c - 1), 0) AS extra
             FROM (SELECT COUNT(*) AS c FROM verses GROUP BY version_id, book_id, chapter, verse $having) d",
        )->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return [0, 0];
        }

        return [(int) $row['groups_count'], (int) $row['extra']];
    }

    /** @return array<int, array{code: string, c: int}> */
    private function duplicatesByVersion(): array
    {
        return $this->queryStatement(
            'SELECT v.code AS code, COUNT(*) AS c
             FROM (SELECT version_id FROM verses GROUP BY version_id, book_id, chapter, verse HAVING COUNT(*) > 1) d
             JOIN versions v ON v.id = d.version_id
             GROUP BY v.code ORDER BY c DESC',
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function queryStatement(string $sql): PDOStatement
    {
        $stmt = $this->pdo->query($sql);
        if ($stmt === false) {
            throw new RuntimeException('Audit query failed: ' . $sql);
        }

        return $stmt;
    }

    private function scalarInt(string $sql): int
    {
        return (int) $this->queryStatement($sql)->fetchColumn();
    }

    private function deleteIdenticalDuplicates(): int
    {
        $this->pdo->beginTransaction();
        try {
            $deleted = $this->pdo->exec(
                'DELETE FROM verses WHERE id NOT IN (
                     SELECT MIN(id) FROM verses GROUP BY version_id, book_id, chapter, verse, text
                 ) AND (version_id, book_id, chapter, verse) IN (
                     SELECT version_id, book_id, chapter, verse FROM verses
                     GROUP BY version_id, book_id, chapter, verse
                     HAVING COUNT(*) > 1 AND COUNT(DISTINCT text) = 1
                 )',
            );
            $this->pdo->commit();
            return (int) $deleted;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
