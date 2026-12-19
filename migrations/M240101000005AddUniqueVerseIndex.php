<?php

declare(strict_types=1);

namespace App\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;

/**
 * Replaces the plain lookup index with a unique one now that every dump
 * is duplicate-free (see docs/data-quality.md). It also guards future
 * imports against duplicate (version, book, chapter, verse) rows.
 */
final class M240101000005AddUniqueVerseIndex implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->createIndex('verses', 'idx_verses_unique_ref', ['version_id', 'book_id', 'chapter', 'verse'], 'UNIQUE');
        $b->dropIndex('verses', 'idx_verses_lookup');
    }

    public function down(MigrationBuilder $b): void
    {
        $b->createIndex('verses', 'idx_verses_lookup', ['version_id', 'book_id', 'chapter', 'verse']);
        $b->dropIndex('verses', 'idx_verses_unique_ref');
    }
}
