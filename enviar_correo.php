<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

/**
 * Envía el correo por la API HTTPS de Brevo (puerto 443).
 * Sirve en Render gratis, que bloquea los puertos SMTP 25/465/587.
 */
function enviarPorBrevo(string $para, string $nombre, string $asunto, string $html, string $texto): array
{
    $apiKey = env('BREVO_API_KEY');
    $from   = env('SMTP_FROM');
    if (!$apiKey || !$from) {
        return [false, 'Falta BREVO_API_KEY o SMTP_FROM en las variables de entorno.'];
    }

    $payload = json_encode([
        'sender'      => ['name' => env('SMTP_FROM_NAME', 'Plataforma Escolar'), 'email' => $from],
        'to'          => [['email' => $para, 'name' => $nombre]],
        'subject'     => $asunto,
        'htmlContent' => $html,
        'textContent' => $texto,
    ]);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $apiKey,
        ],
    ]);
    $respuesta = curl_exec($ch);
    $codigo    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($ch);
    curl_close($ch);

    if ($respuesta === false) {
        return [false, 'No se pudo contactar a Brevo: ' . $errorCurl];
    }
    if ($codigo >= 200 && $codigo < 300) {
        return [true, ''];
    }
    $detalle = json_decode($respuesta, true);
    return [false, 'Brevo respondió ' . $codigo . ': ' . ($detalle['message'] ?? $respuesta)];
}

/** Envía el correo por SMTP clásico (PHPMailer). Útil en local o en un plan de pago. */
function enviarPorSmtp(string $para, string $nombre, string $asunto, string $html, string $texto): array
{
    require_once __DIR__ . '/vendor/autoload.php';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = env('SMTP_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = env('SMTP_USER');
        $mail->Password   = env('SMTP_PASS');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) env('SMTP_PORT', 587);
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(env('SMTP_FROM', env('SMTP_USER')), env('SMTP_FROM_NAME', 'Plataforma Escolar'));
        $mail->addAddress($para, $nombre);

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $html;
        $mail->AltBody = $texto;
        $mail->send();
        return [true, ''];
    } catch (Exception $e) {
        return [false, 'No se pudo enviar el correo. Error: ' . $mail->ErrorInfo];
    }
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['email'], $input['nombre'], $input['telefono'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos.']);
    exit;
}
if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'El correo no es válido.']);
    exit;
}

// Escapar datos del usuario antes de ponerlos en el HTML
$nombre   = htmlspecialchars($input['nombre'], ENT_QUOTES, 'UTF-8');
$email    = htmlspecialchars($input['email'], ENT_QUOTES, 'UTF-8');
$telefono = htmlspecialchars($input['telefono'], ENT_QUOTES, 'UTF-8');

$asunto = 'Datos de Registro - Plataforma Escolar';
$html = "
    <h2>¡Hola, {$nombre}!</h2>
    <p>Tus datos han sido registrados exitosamente en nuestra plataforma:</p>
    <ul>
        <li><b>Correo:</b> {$email}</li>
        <li><b>Teléfono:</b> {$telefono}</li>
    </ul>
    <p>¡Gracias por utilizar nuestro sistema!</p>
";
$texto = "Hola {$input['nombre']}, tus datos registrados son: Email: {$input['email']}, Teléfono: {$input['telefono']}";

// MAIL_DRIVER=brevo (API por HTTPS) o smtp (por defecto)
// Si no se define MAIL_DRIVER pero sí hay BREVO_API_KEY, se usa Brevo automáticamente.
$driver = strtolower((string) env('MAIL_DRIVER', env('BREVO_API_KEY') ? 'brevo' : 'smtp'));
[$ok, $error] = ($driver === 'brevo')
    ? enviarPorBrevo($input['email'], $input['nombre'], $asunto, $html, $texto)
    : enviarPorSmtp($input['email'], $input['nombre'], $asunto, $html, $texto);

if ($ok) {
    echo json_encode(['success' => true, 'message' => '¡Correo enviado exitosamente al usuario!']);
} else {
    error_log('Error de correo: ' . $error);
    echo json_encode(['success' => false, 'message' => $error]);
}