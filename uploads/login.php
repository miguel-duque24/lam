<?php
// Incluir el archivo de conexión
require_once('conex.php');

// Recibir los datos del cliente Flutter
$correo = $_POST['correo'];
$contrasena = $_POST['contrasena'];

try {
    // Consulta SQL para verificar si el correo está registrado
    $stmt_check = $pdo->prepare("SELECT * FROM usuario WHERE correo = :correo");
    $stmt_check->bindParam(':correo', $correo);
    $stmt_check->execute();
    $user = $stmt_check->fetch();

    if ($user) {
        // El correo está registrado, verificar la contraseña
        $hashedPassword = hash('sha256', $contrasena);
        if ($user['contrasena'] == $hashedPassword) {
            // Contraseña correcta, el usuario puede iniciar sesión
            // Devolver el ID de usuario y el token de sesión junto con el mensaje de éxito
            echo json_encode(array("message" => "Inicio de sesión exitoso", "user_id" => $user['id'], "session_token" => $user['session_token']));
        } else {
            // Contraseña incorrecta
            echo json_encode(array("error" => "Contraseña incorrecta"));
        }
    } else {
        // El correo no está registrado
        echo json_encode(array("error" => "Correo no encontrado"));
    }
} catch (PDOException $e) {
    echo json_encode(array("error" => "Error al realizar el inicio de sesión: " . $e->getMessage()));
}
?>
