<?php

declare(strict_types=1);

namespace App\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Schema\Column\ColumnBuilder;

final class M240101000001CreateTestamentsTable implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->createTable('testaments', [
            'id' => ColumnBuilder::primaryKey(),
            'name' => ColumnBuilder::string(50)->notNull(),
            'name_pt' => ColumnBuilder::string(50)->notNull(),
        ]);
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable('testaments');
    }
}
