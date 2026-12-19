<?php

declare(strict_types=1);

namespace App\Migration;

use Yiisoft\Db\Constraint\ForeignKey;
use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Schema\Column\ColumnBuilder;

final class M240101000004CreateVersesTable implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->createTable('verses', [
            'id' => ColumnBuilder::primaryKey(),
            'version_id' => ColumnBuilder::integer()->notNull()
                ->reference(new ForeignKey(foreignTableName: 'versions', foreignColumnNames: ['id'])),
            'book_id' => ColumnBuilder::integer()->notNull()
                ->reference(new ForeignKey(foreignTableName: 'books', foreignColumnNames: ['id'])),
            'chapter' => ColumnBuilder::integer()->notNull(),
            'verse' => ColumnBuilder::integer()->notNull(),
            'text' => ColumnBuilder::text()->notNull(),
        ]);

        // NOTE: no UNIQUE(version_id, book_id, chapter, verse) yet — some
        // source dumps still contain divergent duplicates (see docs/data-quality.md).
        $b->createIndex('verses', 'idx_verses_lookup', ['version_id', 'book_id', 'chapter', 'verse']);
        $b->createIndex('verses', 'idx_verses_book_chap', ['book_id', 'chapter', 'verse']);
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable('verses');
    }
}
