<?php
// This file creates the database connection using Pecee-Pixie.
// It reads credentials from .env so nothing is hardcoded.
// Called once in index.php, the connection is passed to repositories.

namespace App\Config;

use Pecee\Pixie\Connection;
use Pecee\Pixie\QueryBuilder\QueryBuilderHandler;

class Database
{
    private static ?QueryBuilderHandler $queryBuilder = null;

    // Singleton pattern — only one connection for the entire app.
    // If the connection already exists, return it instead of creating a new one.
    // This prevents opening 50 MySQL connections on one request.
    public static function getQueryBuilder(): QueryBuilderHandler
    {
        if (self::$queryBuilder === null) {
            $config = [
                'driver'   => 'mysql',
                'host'     => $_ENV['DB_HOST'] ?? '127.0.0.1',
                'port'     => $_ENV['DB_PORT'] ?? '3306',
                'database' => $_ENV['DB_DATABASE'] ?? 'guestmatchr',
                'username' => $_ENV['DB_USERNAME'] ?? 'root',
                'password' => $_ENV['DB_PASSWORD'] ?? '',
                'charset'  => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ];

            $connection = new Connection('mysql', $config);
            self::$queryBuilder = $connection->getQueryBuilder();
        }

        return self::$queryBuilder;
    }
}