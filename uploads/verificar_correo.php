<?php
// Incluir el archivo de conexión
require_once('conex.php');

try {
    // Obtener el correo y el OTP desde la solicitud POST
    $correo = $_POST['correo']; // Cambiar 'email' a 'correo'
    $otp = $_POST['otp'];

    // Verificar si el correo está en la base de datos
    $query = $pdo->prepare("SELECT * FROM usuario WHERE correo = :correo"); // Cambiar 'email' a 'correo'
    $query->bindParam(':correo', $correo); // Cambiar 'email' a 'correo'
    $query->execute();

    // Si el correo existe
    if ($query->rowCount() > 0) {
        // Actualizar la columna cod_otp con el OTP recibido desde Flutter
        $updateQuery = $pdo->prepare("UPDATE usuario SET cod_otp = :otp, fecha_sys = NOW() WHERE correo = :correo"); // Cambiar 'email' a 'correo'
        $updateQuery->bindParam(':correo', $correo); // Cambiar 'email' a 'correo'
        $updateQuery->bindParam(':otp', $otp);
        $updateQuery->execute();

        // Enviar respuesta JSON con éxito
        echo json_encode(array('status' => 'success', 'message' => 'OTP recibido y actualizado'));
    } else {
        // Si el correo no existe, devolver un mensaje de error
        echo json_encode(array('status' => 'error', 'message' => 'Correo no encontrado'));
    }
} catch (PDOException $e) {
    // Manejo de errores
    echo json_encode(array('status' => 'error', 'message' => 'Error de conexión: ' . $e->getMessage()));
}
?>
