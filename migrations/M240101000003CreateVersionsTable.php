<?php

declare(strict_types=1);

namespace App\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Schema\Column\ColumnBuilder;

final class M240101000003CreateVersionsTable implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->createTable('versions', [
            'id' => ColumnBuilder::primaryKey(),
            'code' => ColumnBuilder::string(20)->notNull(),
            'name' => ColumnBuilder::string(150)->notNull(),
            'language' => ColumnBuilder::string(10)->notNull(),
        ]);

        $b->createIndex('versions', 'idx_versions_code_unique', ['code'], 'UNIQUE');
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable('versions');
    }
}
