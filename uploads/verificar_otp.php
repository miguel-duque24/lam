<?php
// Incluir el archivo de conexión
require_once('conex.php');

try {
    // Obtener el correo y el OTP desde la solicitud POST
    $correo = $_POST['correo'] ?? null;
    $otp = $_POST['otp'] ?? null;

    // Verificar que el correo y el OTP no estén vacíos
    if ($correo && $otp) {
        // Consultar si el correo existe en la base de datos
        $query = $pdo->prepare("SELECT * FROM usuario WHERE correo = :correo");
        $query->bindParam(':correo', $correo);
        $query->execute();

        // Si el correo existe en la base de datos
        if ($query->rowCount() > 0) {
            // Obtener los datos del usuario
            $usuario = $query->fetch(PDO::FETCH_ASSOC);

            // Verificar si el OTP coincide con el registrado en la base de datos
            if ($usuario['cod_otp'] == $otp) {
                // Responder con éxito si el OTP es correcto
                echo json_encode(array('status' => 'success', 'message' => 'OTP verificado correctamente'));
            } else {
                // Responder con error si el OTP es incorrecto
                echo json_encode(array('status' => 'error', 'message' => 'OTP incorrecto'));
            }
        } else {
            // Responder con error si el correo no existe
            echo json_encode(array('status' => 'error', 'message' => 'Correo no encontrado'));
        }
    } else {
        // Responder con error si faltan parámetros
        echo json_encode(array('status' => 'error', 'message' => 'Faltan parámetros de correo o OTP'));
    }
} catch (PDOException $e) {
    // Manejo de errores de conexión
    echo json_encode(array('status' => 'error', 'message' => 'Error de conexión: ' . $e->getMessage()));
}
?>
