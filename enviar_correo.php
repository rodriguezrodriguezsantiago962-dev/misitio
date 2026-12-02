<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Cargar el autoloader de Composer
require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

// Obtener los datos enviados por JavaScript
$input = json_decode(file_get_contents('php://input'), true);

if (isset($input['email']) && isset($input['nombre']) && isset($input['telefono'])) {
    $mail = new PHPMailer(true);

    try {
        // Configuración SMTP: todo viene del archivo .env
        $mail->isSMTP();
        $mail->Host       = env('SMTP_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = env('SMTP_USER');
        $mail->Password   = env('SMTP_PASS');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) env('SMTP_PORT', 587);
        $mail->CharSet    = 'UTF-8';

        // Remitente y Destinatario
        $mail->setFrom(env('SMTP_FROM', env('SMTP_USER')), env('SMTP_FROM_NAME', 'Plataforma Escolar'));
        $mail->addAddress($input['email'], $input['nombre']);

        // Escapar datos del usuario antes de ponerlos en el HTML del correo
        $nombre   = htmlspecialchars($input['nombre'], ENT_QUOTES, 'UTF-8');
        $email    = htmlspecialchars($input['email'], ENT_QUOTES, 'UTF-8');
        $telefono = htmlspecialchars($input['telefono'], ENT_QUOTES, 'UTF-8');

        // Contenido del correo
        $mail->isHTML(true);
        $mail->Subject = 'Datos de Registro - Plataforma Escolar';
        $mail->Body    = "
            <h2>¡Hola, {$nombre}!</h2>
            <p>Tus datos han sido registrados exitosamente en nuestra plataforma:</p>
            <ul>
                <li><b>Correo:</b> {$email}</li>
                <li><b>Teléfono:</b> {$telefono}</li>
            </ul>
            <p>¡Gracias por utilizar nuestro sistema!</p>
        ";
        $mail->AltBody = "Hola {$input['nombre']}, tus datos registrados son: Email: {$input['email']}, Teléfono: {$input['telefono']}";

        $mail->send();
        echo json_encode(['success' => true, 'message' => '¡Correo enviado exitosamente al usuario!']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => "No se pudo enviar el correo. Error: {$mail->ErrorInfo}"]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos.']);
}
?>