<?php
/** Minimal bridge for v1's existing queries; this is not a general MySQL driver. */
function mysql_query($query, $connection = null)
{
    $connection ??= $GLOBALS['id_connect'];
    // Quote identifiers only outside string literals (e.g. the column "user").
    $parts = preg_split("/('(?:''|\\\\.|[^'\\\\])*')/s", $query, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => &$part) {
        if ($i % 2 === 0) {
            $part = preg_replace_callback('/`([^`]+)`|\buser\b/i',
                fn($m) => '"' . ($m[1] ?? 'user') . '"', $part);
        }
    }
    unset($part);
    $result = pg_query($connection, implode('', $parts));
    $GLOBALS['evol_last_result'] = $result;
    return $result;
}

function mysql_num_rows($result) { return pg_num_rows($result); }
function mysql_num_fields($result) { return pg_num_fields($result); }
function mysql_fetch_array($result) { return pg_fetch_array($result, null, PGSQL_BOTH); }
function mysql_free_result($result) { return pg_free_result($result); }
function mysql_result($result, $row, $field = 0)
{
    if ($row < 0 || $row >= pg_num_rows($result)) {
        return false;
    }
    return pg_fetch_result($result, (int) $row, $field);
}
function mysql_error($connection = null) { return pg_last_error($connection ?? $GLOBALS['id_connect']); }
function mysql_affected_rows($connection = null)
{
    $result = $GLOBALS['evol_last_result'] ?? false;
    return $result ? pg_affected_rows($result) : -1;
}
function mysql_insert_id($connection = null)
{
    $result = pg_query($connection ?? $GLOBALS['id_connect'], 'SELECT lastval()');
    return $result ? (int) pg_fetch_result($result, 0, 0) : 0;
}
function mysql_fetch_field($result, $offset)
{
    return (object) ['name' => pg_field_name($result, $offset), 'primary_key' => 0];
}
function mysql_field_len($result, $offset)
{
    // PostgreSQL reports -1 for varchar sizes; look up the declared length.
    $table = pg_field_table($result, $offset);
    $field = pg_field_name($result, $offset);
    $meta = pg_query_params($GLOBALS['id_connect'],
        'SELECT character_maximum_length FROM information_schema.columns
         WHERE table_schema = $1 AND table_name = $2 AND column_name = $3',
        ['legacy_v1', $table, $field]);
    return (int) (pg_fetch_result($meta, 0, 0) ?: 255);
}
