<?php
// Compatibility for the small mysql_* API used by v1, backed by PostgreSQL.
require_once __DIR__ . '/legacy_db.php';

$id_connect = pg_connect(''); // Uses the devcontainer PG* environment variables.
if (!$id_connect) {
    http_response_code(503);
    exit('No se ha podido conectar con PostgreSQL.');
}
pg_set_client_encoding($id_connect, 'WIN1252');
pg_query($id_connect, 'SET search_path TO legacy_v1');
pg_query($id_connect, "SET TIME ZONE 'Europe/Madrid'");
