<?php
// Incluir el archivo de conexión
require_once('conex.php');

try {
    // Obtener el correo y la nueva contraseña desde la solicitud POST
    $correo = $_POST['correo']; // El correo recibido desde Flutter
    $nueva_contrasena = $_POST['nueva_contrasena']; // La nueva contraseña proporcionada

    // Verificar si los datos necesarios están presentes
    if (empty($correo) || empty($nueva_contrasena)) {
        echo json_encode(array('status' => 'error', 'message' => 'Faltan datos: correo o nueva contraseña.'));
        exit;
    }

    // Verificar si el correo existe en la base de datos
    $query = $pdo->prepare("SELECT * FROM usuario WHERE correo = :correo");
    $query->bindParam(':correo', $correo);
    $query->execute();

    // Si el correo existe
    if ($query->rowCount() > 0) {
        // Actualizar la contraseña en la base de datos sin encriptar
        $updateQuery = $pdo->prepare("UPDATE usuario SET contrasena = :contrasena WHERE correo = :correo");
        $updateQuery->bindParam(':correo', $correo);
        $updateQuery->bindParam(':contrasena', $nueva_contrasena);
        $updateQuery->execute();

        // Enviar respuesta JSON con éxito
        echo json_encode(array('status' => 'success', 'message' => 'Contraseña actualizada con éxito.'));
    } else {
        // Si el correo no existe, devolver un mensaje de error
        echo json_encode(array('status' => 'error', 'message' => 'Correo no encontrado.'));
    }
} catch (PDOException $e) {
    // Manejo de errores
    echo json_encode(array('status' => 'error', 'message' => 'Error de conexión: ' . $e->getMessage()));
}
?>


