<?php

declare(strict_types=1);

use App\Db\ConnectionFactory;
use App\Repository\BibleRepository;
use App\Repository\BibleRepositoryInterface;
use Psr\Container\ContainerInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Driver\Pdo\AbstractPdoConnection;

/** @var array $params */

return [
    ConnectionInterface::class => static fn() => ConnectionFactory::create($params['db']),

    // Shared with the Yii DB connection; used by the bulk import command.
    PDO::class => static function (ContainerInterface $container) {
        /** @var AbstractPdoConnection $connection */
        $connection = $container->get(ConnectionInterface::class);
        return $connection->getActivePDO();
    },

    BibleRepositoryInterface::class => BibleRepository::class,
];
