<?php
require_once __DIR__ . '/../config.php';

$appEnv = getenv('APP_ENV') ?: 'development';

if ($appEnv === 'localhost') {
    $dbHost = getenv('DB_HOST');
    $dbUser = getenv('DB_USER');
    $dbPass = getenv('DB_PASSWORD');
    $dbName = getenv('DB_NAME');
} else if ($appEnv === 'development') {
    $dbHost = getenv('DB_HOST_DEV');
    $dbUser = getenv('DB_USER_DEV');
    $dbPass = getenv('DB_PASSWORD_DEV');
    $dbName = getenv('DB_NAME_DEV');
} else {
    $dbHost = getenv('DB_HOST_PROD');
    $dbUser = getenv('DB_USER_PROD');
    $dbPass = getenv('DB_PASSWORD_PROD');
    $dbName = getenv('DB_NAME_PROD');
}

define('DB_SERVER', $dbHost);
define('DB_USERNAME', $dbUser);
define('DB_PASSWORD', $dbPass);
define('DB_NAME', $dbName);

class Database {
    public $sql;

    public function connect() {
        $this->sql = null;

        // Evita que erros do mysqli virem warnings/exceções no output (o
        // relatório BUG-009 mostrou display_errors expondo caminho do servidor)
        mysqli_report(MYSQLI_REPORT_OFF);
        $this->sql = @mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

        if ($this->sql === false) {
            // Falha de conexão: 500 com log do erro real, sem vazar detalhes
            error_log('[projeto-qa] Falha de conexão com o banco: ' . mysqli_connect_error());
            http_response_code(500);
            echo json_encode(['error' => 'Falha de conexão com o banco de dados']);
            exit;
        }

        // BUG-001 (causa latente): sem charset declarado, o MySQL devolve os
        // bytes da tabela latin1 e o json_encode falha silenciosamente
        // (retorna false -> corpo vazio com HTTP 200). Com o charset utf8 o
        // próprio MySQL converte latin1 -> UTF-8 ao devolver as linhas.
        mysqli_set_charset($this->sql, 'utf8');

        return $this->sql;
    }
}
