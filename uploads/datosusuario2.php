<?php
require_once('conex.php');

// Obtener el ID del usuario desde la solicitud POST o GET
$user_id = isset($_REQUEST['user_id']) ? $_REQUEST['user_id'] : null;

if (!$user_id) {
    // Si no se proporciona un ID de usuario, devuelve un mensaje de error
    echo json_encode(array('error' => 'ID de usuario no proporcionado'));
    exit;
}

try {
    // Preparar la consulta SQL para seleccionar los datos del usuario por su ID
    $stmt = $pdo->prepare("SELECT id, nombres, apellidos, correo, num_tele, archivo  FROM usuario WHERE id = :user_id");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();

    // Obtener los datos del usuario
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Si no se encuentra ningún usuario con el ID proporcionado, devuelve un mensaje de error
        echo json_encode(array('error' => 'Usuario no encontrado'));
        exit;
    }

    // Si el usuario tiene una imagen (archivo), la codificamos en base64
    if ($user['archivo']) {
        $user['archivo'] = base64_encode($user['archivo']); // Codifica la imagen a base64
    }

    // Devuelve los datos del usuario como respuesta en formato JSON
    echo json_encode($user);
} catch (PDOException $e) {
    // Si ocurre algún error en la conexión o la consulta, devuelve un mensaje de error
    echo json_encode(array('error' => 'Error al buscar usuario: ' . $e->getMessage()));
}
?>

