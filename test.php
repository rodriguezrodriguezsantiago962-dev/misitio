<?php
// Prueba rápida de conexión (usa las variables del .env). Bórralo en producción.
header('Content-Type: text/plain; charset=utf-8');
include __DIR__ . '/conexion.php';
echo "Conexion exitosa a la base de datos";
$conexion->close();
