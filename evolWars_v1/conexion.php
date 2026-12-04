<?php
declare(strict_types=1);

$host = trim(getenv('PGHOST') ?: 'postgres');
$port = trim(getenv('PGPORT') ?: '5432');
$database = trim(getenv('PGDATABASE') ?: 'evolwars');
$username = trim(getenv('PGUSER') ?: 'evolwars');
$password = getenv('PGPASSWORD') ?: 'evolwars_dev';
$schema = trim(getenv('PGSCHEMA') ?: 'legacy_v1');

if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $schema)) {
    throw new RuntimeException('El esquema PostgreSQL configurado no es válido.');
}

$dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $database);
$pdo = new PDO($dsn, $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$pdo->exec("SET client_encoding TO 'UTF8'");
$pdo->exec('SET search_path TO "' . str_replace('"', '""', $schema) . '"');
$pdo->exec("SET TIME ZONE 'Europe/Madrid'");
