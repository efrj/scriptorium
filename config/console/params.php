<?php

declare(strict_types=1);

use App\Command\AuditBibleCommand;
use App\Command\ImportBibleCommand;

return [
    'yiisoft/db-migration' => [
        'newMigrationNamespace' => 'App\\Migration',
        'newMigrationPath' => '',
        'sourceNamespaces' => ['App\\Migration'],
        'sourcePaths' => [],
    ],

    'yiisoft/yii-console' => [
        'commands' => [
            'bible/import' => ImportBibleCommand::class,
            'bible/audit' => AuditBibleCommand::class,
        ],
    ],
];
