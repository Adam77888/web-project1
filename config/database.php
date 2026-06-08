<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'student_registration';
const DB_USER = 'root';
const DB_PASS = '';

final class DbStatement
{
    private mysqli_stmt|false $stmt;
    private ?mysqli_result $result = null;

    public function __construct(mysqli_stmt|false $stmt, ?mysqli_result $result = null)
    {
        $this->stmt = $stmt;
        $this->result = $result;
    }

    public function execute(array $params = []): bool
    {
        if ($this->stmt === false) {
            throw new RuntimeException('Failed to prepare statement.');
        }

        if (!empty($params)) {
            $types = '';
            $values = [];

            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
                $values[] = $param;
            }

            $refs = [];
            foreach ($values as $key => $value) {
                $refs[$key] = &$values[$key];
            }

            array_unshift($refs, $types);
            call_user_func_array([$this->stmt, 'bind_param'], $refs);
        }

        $ok = $this->stmt->execute();
        $res = $this->stmt->get_result();
        $this->result = ($res instanceof mysqli_result) ? $res : null;
        return $ok;
    }

    public function fetch(): array|false
    {
        if (!$this->result instanceof mysqli_result) {
            return false;
        }
        return $this->result->fetch_assoc() ?: false;
    }

    public function fetchAll(): array
    {
        if (!$this->result instanceof mysqli_result) {
            return [];
        }
        return $this->result->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if (!$this->result instanceof mysqli_result) {
            return false;
        }

        $row = $this->result->fetch_row();
        if (!is_array($row) || !array_key_exists($column, $row)) {
            return false;
        }

        return $row[$column];
    }
}

final class DbConnection
{
    private mysqli $mysqli;
    private bool $inTransaction = false;

    public function __construct(mysqli $mysqli)
    {
        $this->mysqli = $mysqli;
    }

    public function prepare(string $query): DbStatement
    {
        return new DbStatement($this->mysqli->prepare($query));
    }

    public function query(string $query): DbStatement
    {
        $result = $this->mysqli->query($query);
        return new DbStatement(false, ($result instanceof mysqli_result) ? $result : null);
    }

    public function beginTransaction(): bool
    {
        $ok = $this->mysqli->begin_transaction();
        if ($ok) {
            $this->inTransaction = true;
        }
        return $ok;
    }

    public function commit(): bool
    {
        $ok = $this->mysqli->commit();
        if ($ok) {
            $this->inTransaction = false;
        }
        return $ok;
    }

    public function rollBack(): bool
    {
        $ok = $this->mysqli->rollback();
        if ($ok) {
            $this->inTransaction = false;
        }
        return $ok;
    }

    public function inTransaction(): bool
    {
        return $this->inTransaction;
    }
}

function db(): DbConnection
{
    static $db = null;

    if ($db instanceof DbConnection) {
        return $db;
    }

    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $mysqli->set_charset('utf8mb4');
    $db = new DbConnection($mysqli);
    return $db;
}
