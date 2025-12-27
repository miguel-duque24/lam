<?php
require_once('conex.php');

// Verificar si se recibió un ID de imagen
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // Preparar la consulta SQL para seleccionar la imagen por ID
        $stmt = $pdo->prepare("SELECT archivo, tipo FROM multimedia WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute(); // Ejecutar la consulta

        $imagen = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($imagen) {
            // Establecer el tipo de contenido de la respuesta
            header("Content-Type: image/jpeg"); // Cambia esto si tus imágenes no son JPEG
            echo $imagen['archivo'];
        } else {
            // Manejar error si la imagen no se encuentra
            http_response_code(404);
            echo "Imagen no encontrada.";
        }
    } catch (PDOException $e) {
        // Manejar errores
        http_response_code(500);
        echo "Error al recuperar la imagen: " . $e->getMessage();
    }
} else {
    http_response_code(400);
    echo "ID de imagen no proporcionado.";
}
?>

