<?php
date_default_timezone_set('America/Sao_Paulo');
$data = date("y-m-d H:i:s");
require_once __DIR__ . '/../config/database.php';

class DatabaseHandler {
    private $db;

    public function __construct($db) {
       $this->db = $db;
    }

    public function create($table, $data) {
        $dataBase = $this->db;
        $columns = implode(", ", array_keys($data));
        $values = implode(", ", array_map([$this, 'quoteValue'], array_values($data)));
        
        $sql = "INSERT INTO $table ($columns) VALUES ($values)";
        $result = mysqli_query($dataBase, $sql);

        if (!$result) {
            return ['error' => 'Insert fail: ' . mysqli_error($dataBase)];
        }
       
        return $data;
    }

    protected function quoteValue($value) {
        return "'" . mysqli_real_escape_string($this->db, $value) . "'";
    }

    /**
     * ID gerado pela coluna AUTO_INCREMENT do último INSERT nesta conexão.
     */
    public function lastInsertId() {
        return mysqli_insert_id($this->db);
    }

    public function read($table, $conditions = [], $columns = '*') {
        $where = '';
        $params = [];
        $types = '';
        $dataBase = $this->db;
       
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', array_map(function($k, $v) use ($dataBase) {
                return "$k = '" . mysqli_real_escape_string($dataBase, $v) . "'";
            }, array_keys($conditions), $conditions));
        }

        $sql = "SELECT $columns FROM $table $where";
        $result = mysqli_query($dataBase, $sql);

        if (!$result) {
            return ['error' => 'Select fail: ' . mysqli_error($dataBase)];
        }

        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
   
        return $data;
    }

    public function getLastInsertId(): int {
     return (int) $this->db->insert_id;   // ajuste "db" para o nome real usado nos outros métodos
    }

    public function update($table, $data, $conditions) {
        $dataBase = $this->db;
        $set = implode(", ", array_map(function($k) use ($data) {
            return "$k = '" . mysqli_real_escape_string($this->db, $data[$k]) . "'";
        }, array_keys($data)));
        $where = implode(" AND ", array_map(function($k) use ($conditions) {
            return "$k = '" . mysqli_real_escape_string($this->db, $conditions[$k]) . "'";
        }, array_keys($conditions)));
        $sql = "UPDATE $table SET $set WHERE $where";

        $result = mysqli_query($dataBase, $sql);

        if (!$result) {
            return ['error' => 'Update fail: ' . mysqli_error($dataBase)];
        }

        // Retorna os dados atualizados
        return $this->read($table, $conditions);
    }

    public function delete($table, $conditions) {
        $where = '';
        $params = [];
        $types = '';
        $dataBase = $this->db;
       
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', array_map(function($k, $v) use ($dataBase) {
                return "$k = '" . mysqli_real_escape_string($dataBase, $v) . "'";
            }, array_keys($conditions), $conditions));
        }

        $sql = "DELETE FROM $table $where";
        $result = mysqli_query($dataBase, $sql);

        if (!$result) {
            return ['error' => 'Delete fail: ' . mysqli_error($dataBase)];
        }

        // BUG-004: expõe quantas linhas foram removidas, para o controller
        // distinguir exclusão real (204) de ID inexistente (404)
        return ['success' => 'Record deleted successfully', 'affected' => mysqli_affected_rows($dataBase)];
    }
}
?>
