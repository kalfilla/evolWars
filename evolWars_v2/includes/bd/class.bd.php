<?php
/** PostgreSQL adapter preserving the result API used by the legacy DAOs. */
class cBD
{
    private $con;

    private function connection()
    {
        if ($this->con === null) {
            $this->con = new PDO(
                'pgsql:host=' . global_variables::$bd_servidor
                . ';port=' . global_variables::$bd_port
                . ';dbname=' . global_variables::$bd_bbdd,
                global_variables::$bd_usuario,
                global_variables::$bd_password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            // v1 has tables with the same names; always use the v2 schema.
            $this->con->exec('SET search_path TO legacy_v2');
            // The original pages and forms use ISO-8859-1.
            $this->con->exec("SET client_encoding TO 'LATIN1'");
        }
        return $this->con;
    }

    private function prepare($sql, $params)
    {
        $sql = str_replace('`', '"', $sql);
        // PostgreSQL requires quotes for the mixed-case legacy audit columns.
        $sql = preg_replace(
            '/(?<![a-zA-Z0-9_"\'])\b((?:users|teams|squads)_(?:isAdmin|userAlta|fechaAlta|userModi|fechaModi|userBaja|fechaBaja))\b(?!")/',
            '"$1"',
            $sql
        );
        $stmt = $this->connection()->prepare($sql);
        foreach (array_values(is_array($params) ? $params : [$params]) as $index => $value) {
            $type = $value === null ? PDO::PARAM_NULL
                : ((is_int($value) || is_bool($value)) ? PDO::PARAM_INT : PDO::PARAM_STR);
            $stmt->bindValue($index + 1, is_bool($value) ? (int) $value : $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    public function consultarSQL($sql)
    {
        return $this->consultarSQLParams($sql, []);
    }

    public function consultarSQLParams($sql, $params)
    {
        return new cBDResult($this->prepare($sql, $params));
    }

    public function ejecutarSQLParams($sql, $params)
    {
        return $this->prepare($sql, $params)->rowCount() > 0;
    }
}

class cBDResult
{
    public $num_rows;
    private $rows;
    private $position = 0;

    public function __construct($stmt)
    {
        $this->rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc()
    {
        return $this->rows[$this->position++] ?? null;
    }

    public function fetch_object()
    {
        $row = $this->fetch_assoc();
        return $row === null ? null : (object) $row;
    }
}
