<?php
if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: index.html");
    exit; // Salir para evitar que el script continúe
}

require 'phpmailer/PHPMailer.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;

// Obtener datos del cuerpo de la solicitud
$email_destino = $_POST['correo']; // Correo que envía Flutter
$otp = $_POST['otp']; // OTP enviado desde Flutter

// Verificar que se recibieron ambos parámetros
if (empty($email_destino) || empty($otp)) {
    die('Error: Datos insuficientes.'); // Mensaje de error si faltan datos
}

// Cuerpo del mensaje
$body = <<<HTML
    <h1>Recuperación de Contraseña</h1>
    <p>Se ha solicitado un código de verificación para recuperar su contraseña.</p>
    <h2>Código OTP: $otp</h2>
    <p>Por favor, ingrese este código en la aplicación para continuar con el proceso de recuperación.</p>
HTML;

$mailer = new PHPMailer();
$mailer->setFrom('no-reply@tudominio.com', 'Soporte'); // Cambia el correo y nombre de acuerdo a tus necesidades
$mailer->addAddress($email_destino); // Usar el correo recibido como destino
$mailer->Subject = "Código de Verificación para Recuperación de Contraseña";
$mailer->msgHTML($body);
$mailer->AltBody = strip_tags($body);
$mailer->CharSet = 'UTF-8';

// Enviar el correo
if ($mailer->send()) {
    echo json_encode(['status' => 'success', 'message' => 'El correo ha sido enviado con éxito.']); // Respuesta de éxito
} else {
    echo json_encode(['status' => 'error', 'message' => 'Error al enviar el correo: ' . $mailer->ErrorInfo]); // Mensaje de error
}
?>
