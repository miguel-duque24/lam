<?php
require_once('conex.php');

$correo = $_POST['correo'];

try {
    $stmt = $pdo->prepare("SELECT id FROM registrousuario WHERE correo = :correo");
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        // Devuelve solo el ID del usuario si se encuentra
        echo $usuario['id'];
    } else {
        // Si el usuario no se encuentra, devuelve un código de error 404
        http_response_code(404);
    }
} catch (PDOException $e) {
    // Si hay un error en la consulta, devuelve un código de error 500
    http_response_code(500);
    echo "Error al obtener datos del usuario: " . $e->getMessage();
}
?>

