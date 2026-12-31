<?php
/*
 * PHP 8 compatible PDO replacement for the legacy mysql_* wrapper.
 * The public method names and return conventions are kept for old callers.
 */
class MySQL
{
    public $lastError = '';
    public $lastQuery = '';
    public $result = null;
    public $records = 0;
    public $affected = 0;
    public $rawResults = array();
    public $arrayedResult = array();

    public $hostname;
    public $username;
    public $password;
    public $database;
    public $databaseLink = null;

    private $port = 3306;
    private $host = 'localhost';

    public function __construct($database, $username, $password, $hostname = 'localhost', $port = 3306)
    {
        $this->database = $database;
        $this->username = $username;
        $this->password = $password;
        $this->host = $hostname;
        $this->hostname = $hostname . ':' . $port;
        $this->port = (int)$port;
        $this->Connect();
    }

    private function Connect($persistant = false)
    {
        $this->CloseConnection();

        try {
            $dsn = 'mysql:host=' . $this->hostnameWithoutPort() .
                   ';port=' . $this->port .
                   ';dbname=' . $this->database .
                   ';charset=utf8mb4';

            $options = array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            );

            if ($persistant) {
                $options[PDO::ATTR_PERSISTENT] = true;
            }

            $this->databaseLink = new PDO($dsn, $this->username, $this->password, $options);
            $this->lastError = '';
            return true;
        } catch (PDOException $e) {
            $this->lastError = 'Could not connect to database: ' . $e->getMessage();
            $this->databaseLink = null;
            return false;
        }
    }

    private function hostnameWithoutPort()
    {
        return $this->host;
    }

    private function UseDB()
    {
        return $this->databaseLink instanceof PDO;
    }

    private function SecureData($data)
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (!is_array($value)) {
                    $data[$key] = $this->SecureData($value);
                }
            }
            return $data;
        }

        if ($data === null) {
            return '';
        }

        if (!($this->databaseLink instanceof PDO)) {
            return addslashes((string)$data);
        }

        $quoted = $this->databaseLink->quote((string)$data);
        return substr($quoted, 1, -1);
    }

    public function ExecuteSQL($query)
    {
        $this->lastQuery = $query;
        $this->records = 0;
        $this->affected = 0;
        $this->rawResults = array();
        $this->arrayedResult = array();

        try {
            if (!$this->databaseLink instanceof PDO) {
                throw new RuntimeException('Database connection is not available.');
            }

            $this->result = $this->databaseLink->query($query);
            $this->affected = $this->result->rowCount();

            if ($this->result->columnCount() > 0) {
                $this->rawResults = $this->result->fetchAll(PDO::FETCH_ASSOC);
                $this->records = count($this->rawResults);
                if ($this->records > 0) {
                    return $this->ArrayResults();
                }
            }

            return true;
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->result = false;
            return false;
        }
    }

    public function Insert($vars, $table, $exclude = '')
    {
        if (!is_array($vars) || !$vars) {
            return false;
        }

        $exclude = is_array($exclude) ? $exclude : ($exclude === '' ? array() : array($exclude));
        $exclude[] = 'MAX_FILE_SIZE';

        $query = "INSERT INTO `{$table}` SET ";
        $parts = array();

        foreach ($vars as $key => $value) {
            if (in_array($key, $exclude, true)) {
                continue;
            }
            $safeValue = $this->SecureData($value);
            $parts[] = "`{$key}` = '" . $safeValue . "'";
        }

        if (!$parts) {
            return false;
        }

        return $this->ExecuteSQL($query . implode(', ', $parts));
    }

    public function Delete($table, $where = '', $limit = '', $like = false)
    {
        if (!is_array($where) || count($where) === 0) {
            return false;
        }

        $query = "DELETE FROM `{$table}`";

        if (is_array($where) && count($where) > 0) {
            $parts = array();
            foreach ($where as $key => $value) {
                $safeValue = $this->SecureData($value);
                $parts[] = $like
                    ? "`{$key}` LIKE '%" . $safeValue . "%'"
                    : "`{$key}` = '" . $safeValue . "'";
            }
            $query .= ' WHERE ' . implode(' AND ', $parts);
        } elseif ($where !== '' && $where !== null) {
            return false;
        }

        if ($limit !== '') {
            $query .= ' LIMIT ' . max(0, (int)$limit);
        }

        return $this->ExecuteSQL($query);
    }

    public function Select($from, $where = '', $orderBy = '', $limit = '', $like = false, $operand = 'AND', $cols = '*')
    {
        if (trim((string)$from) === '') {
            return false;
        }

        $query = "SELECT {$cols} FROM `{$from}`";
        if (is_array($where) && count($where) > 0) {
            $parts = array();
            foreach ($where as $key => $value) {
                $safeValue = $this->SecureData($value);
                $parts[] = $like
                    ? "`{$key}` LIKE '%" . $safeValue . "%'"
                    : "`{$key}` = '" . $safeValue . "'";
            }
            $joiner = strtoupper($operand) === 'OR' ? ' OR ' : ' AND ';
            $query .= ' WHERE ' . implode($joiner, $parts);
        }

        if ($orderBy !== '') {
            $query .= ' ORDER BY ' . $orderBy;
        }
        if ($limit !== '') {
            $query .= ' LIMIT ' . max(0, (int)$limit);
        }

        return $this->ExecuteSQL($query);
    }

    public function Update($table, $set, $where, $exclude = '')
    {
        if (trim((string)$table) === '' || !is_array($set) || !is_array($where) || !$set || !$where) {
            return false;
        }

        $exclude = is_array($exclude) ? $exclude : ($exclude === '' ? array() : array($exclude));
        $exclude[] = 'MAX_FILE_SIZE';

        $setParts = array();
        foreach ($set as $key => $value) {
            if (in_array($key, $exclude, true)) {
                continue;
            }
            $safeValue = $this->SecureData($value);
            $setParts[] = "`{$key}` = '" . $safeValue . "'";
        }

        $whereParts = array();
        foreach ($where as $key => $value) {
            $safeValue = $this->SecureData($value);
            $whereParts[] = "`{$key}` = '" . $safeValue . "'";
        }

        if (!$setParts || !$whereParts) {
            return false;
        }

        $query = "UPDATE `{$table}` SET " . implode(', ', $setParts) .
                 ' WHERE ' . implode(' AND ', $whereParts);

        return $this->ExecuteSQL($query);
    }

    public function ArrayResult()
    {
        return $this->rawResults[0] ?? false;
    }

    public function ArrayResults()
    {
        if ($this->records === 1) {
            $this->arrayedResult = $this->rawResults[0];
        } else {
            $this->arrayedResult = $this->rawResults;
        }

        return $this->arrayedResult;
    }

    public function ArrayResultsWithKey($key = 'id')
    {
        $this->arrayedResult = array();

        foreach ($this->rawResults as $row) {
            if (!array_key_exists($key, $row)) {
                continue;
            }
            $this->arrayedResult[$row[$key]] = $row;
        }

        return $this->arrayedResult;
    }

    public function LastInsertID()
    {
        return ($this->databaseLink instanceof PDO) ? $this->databaseLink->lastInsertId() : 0;
    }

    public function CountRows($from, $where = '')
    {
        $result = $this->Select($from, $where, '', '', false, 'AND', 'COUNT(*) AS total');
        if (!is_array($result)) {
            return 0;
        }
        if (isset($result['total'])) {
            return (int)$result['total'];
        }
        return isset($result[0]['total']) ? (int)$result[0]['total'] : 0;
    }

    public function CloseConnection()
    {
        $this->databaseLink = null;
    }
}
