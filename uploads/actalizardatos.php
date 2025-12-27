<?php
// Incluir el archivo de conexión
require_once('conex.php');

// Recibir el identificador único del usuario desde la aplicación Flutter
$correo = $_POST['correo']; // Cambia 'correo' al nombre del parámetro que envías desde Flutter

try {
    // Consulta SQL para obtener los detalles del usuario usando el correo electrónico
    $stmt = $pdo->prepare("SELECT * FROM registrousuario WHERE correo = :correo");
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        // El usuario fue encontrado, devuelve los detalles como JSON
        echo json_encode($usuario);
    } else {
        // El usuario no fue encontrado, devuelve un mensaje de error
        echo "Usuario no encontrado";
    }
} catch (PDOException $e) {
    // Captura cualquier error de la base de datos y devuelve un mensaje de error
    echo "Error al obtener datos del usuario: " . $e->getMessage();
}
?>
