<?php
/**
 * Diagnóstico temporal del correo. NO muestra claves ni contraseñas.
 * Ábrelo en el navegador: https://TU-SITIO.onrender.com/diagnostico_correo.php
 * BÓRRALO del repositorio cuando termines de probar.
 */
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');

function ok($b) { return $b ? 'SI' : 'NO'; }
function puerto($host, $port, $t = 6) {
    $ini = microtime(true);
    $s = @fsockopen($host, $port, $errno, $errstr, $t);
    $ms = round((microtime(true) - $ini) * 1000);
    if ($s) { fclose($s); return "ABIERTO ({$ms} ms)"; }
    return "BLOQUEADO/SIN RESPUESTA ({$errstr}, errno {$errno})";
}

echo "=== 1. Variables de entorno (solo si existen) ===\n";
foreach (['MAIL_DRIVER','BREVO_API_KEY','SMTP_FROM','SMTP_FROM_NAME','SMTP_HOST','SMTP_PORT','SMTP_USER','SMTP_PASS'] as $k) {
    $v = env($k);
    echo str_pad($k, 16) . ': ' . ($v ? 'definida' : 'NO DEFINIDA') . "\n";
}
echo 'MAIL_DRIVER efectivo : ' . (env('MAIL_DRIVER') ?: (env('BREVO_API_KEY') ? 'brevo (automático)' : 'smtp (por defecto)')) . "\n";
$from = (string) env('SMTP_FROM');
echo 'SMTP_FROM con formato de correo válido: ' . ok(filter_var($from, FILTER_VALIDATE_EMAIL)) . "\n";
echo 'Extensión curl: ' . ok(function_exists('curl_init')) . ' | openssl: ' . ok(extension_loaded('openssl')) . "\n";

echo "\n=== 2. Puertos de salida desde este servidor ===\n";
echo 'smtp.gmail.com:587    : ' . puerto('smtp.gmail.com', 587) . "\n";
echo 'smtp.gmail.com:465    : ' . puerto('smtp.gmail.com', 465) . "\n";
echo 'api.brevo.com:443     : ' . puerto('api.brevo.com', 443) . "\n";

echo "\n=== 3. Prueba de la clave de Brevo (HTTPS 443) ===\n";
$key = env('BREVO_API_KEY');
if (!$key) {
    echo "No hay BREVO_API_KEY en este servidor.\n";
} elseif (!function_exists('curl_init')) {
    echo "curl no está disponible.\n";
} else {
    $ch = curl_init('https://api.brevo.com/v3/account');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['accept: application/json', 'api-key: ' . $key],
    ]);
    $r = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($r === false) {
        echo "Sin conexión a Brevo: {$err}\n";
    } else {
        echo "Respuesta HTTP {$code}: ";
        echo $code === 200 ? "clave VÁLIDA\n"
           : ($code === 401 ? "clave INCORRECTA, caducada o eliminada (genera una nueva)\n"
           : "revisa el mensaje en Brevo\n");
    }
}
echo "\nFin. Borra este archivo cuando termines.\n";