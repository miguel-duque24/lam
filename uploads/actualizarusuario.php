<?php
require_once('conex.php');

// Obtener el ID del usuario desde la solicitud POST
$user_id = isset($_POST['user_id']) ? $_POST['user_id'] : null;
$nombre = isset($_POST['nombres']) ? $_POST['nombres'] : null;
$apellido = isset($_POST['apellidos']) ? $_POST['apellidos'] : null;
$correo = isset($_POST['correo']) ? $_POST['correo'] : null;
$telefono = isset($_POST['num_tele']) ? $_POST['num_tele'] : null;

if (!$user_id || !$nombre || !$apellido || !$correo || !$telefono) {
    // Si faltan datos, devuelve un mensaje de error
    echo json_encode(array('error' => 'Datos incompletos para actualizar'));
    exit;
}

try {
    // Preparar la consulta SQL para actualizar los datos del usuario
    $stmt = $pdo->prepare("UPDATE usuario SET nombres = :nombres, apellidos = :apellidos, correo = :correo, num_tele = :num_tele WHERE id = :user_id");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':nombres', $nombre);
    $stmt->bindParam(':apellidos', $apellido);
    $stmt->bindParam(':correo', $correo);
    $stmt->bindParam(':num_tele', $telefono);

    // Ejecutar la actualización
    if ($stmt->execute()) {
        echo json_encode(array('success' => 'Usuario actualizado correctamente'));
    } else {
        echo json_encode(array('error' => 'No se pudo actualizar el usuario'));
    }
} catch (PDOException $e) {
    // Manejar errores de conexión o consulta
    echo json_encode(array('error' => 'Error al actualizar usuario: ' . $e->getMessage()));
}
?>
