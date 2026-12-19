<?php

declare(strict_types=1);

namespace App\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;

final class M240101000004CreateVersesTable implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->createTable('verses', [
            'id' => $b->primaryKey(),
            'version_id' => $b->integer()->notNull()->append('REFERENCES versions(id)'),
            'book_id' => $b->integer()->notNull()->append('REFERENCES books(id)'),
            'chapter' => $b->integer()->notNull(),
            'verse' => $b->integer()->notNull(),
            'text' => $b->text()->notNull(),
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
