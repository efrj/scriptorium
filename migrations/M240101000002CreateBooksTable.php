<?php

declare(strict_types=1);

namespace App\Migration;

use Yiisoft\Db\Constraint\ForeignKey;
use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Schema\Column\ColumnBuilder;

final class M240101000002CreateBooksTable implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->createTable('books', [
            'id' => ColumnBuilder::primaryKey(),
            'testament_id' => ColumnBuilder::integer()->notNull()
                ->reference(new ForeignKey(foreignTableName: 'testaments', foreignColumnNames: ['id'])),
            'position' => ColumnBuilder::integer()->notNull(),
            'name' => ColumnBuilder::string(100)->notNull(),
            'abbreviation' => ColumnBuilder::string(10)->notNull(),
            'name_pt' => ColumnBuilder::string(100)->notNull(),
            'abbreviation_pt' => ColumnBuilder::string(10)->notNull(),
            'chapters_count' => ColumnBuilder::integer()->defaultValue(0),
        ]);
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable('books');
    }
}
