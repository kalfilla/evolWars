<?php
declare(strict_types=1);

/** Return the application's single PostgreSQL connection. */
function databaseConnection(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $connection = new PDO(
        'pgsql:host=' . global_variables::$bd_servidor
            . ';port=' . global_variables::$bd_port
            . ';dbname=' . global_variables::$bd_bbdd,
        global_variables::$bd_usuario,
        global_variables::$bd_password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $connection->exec("SET client_encoding TO 'UTF8'");
    if (global_variables::$bd_schema !== '') {
        $schema = str_replace('"', '""', global_variables::$bd_schema);
        $connection->exec('SET search_path TO "' . $schema . '"');
    }
    return $connection;
}
