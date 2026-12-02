<?php
require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host   = env('DB_HOST', 'db');
$user   = env('DB_USER', 'root');
$pass   = env('DB_PASS', '');
$db     = env('DB_NAME', 'registro_db');
$port   = (int) env('DB_PORT', 3306);
$ssl_ca = env('DB_SSL_CA');
$usar_ssl = filter_var(env('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN);

try {
    $conexion = mysqli_init();

    if ($usar_ssl) {
        $conexion->ssl_set(null, null, $ssl_ca, null, null);
        $flags = MYSQLI_CLIENT_SSL;
    } else {
        $flags = 0;
    }

    $conexion->real_connect($host, $user, $pass, $db, $port, null, $flags);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    error_log('Error de conexión BD: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "Error de conexión con la base de datos."]);
    exit;
}
