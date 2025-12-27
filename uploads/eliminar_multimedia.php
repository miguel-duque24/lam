<?php
require_once('conex.php');

$nombre_archivo = $_POST['nombre_archivo']; // Recibe el nombre del archivo a eliminar

try {
    // Eliminar la imagen de la tabla multimedia utilizando el nombre del archivo recibido
    $stmt = $pdo->prepare("DELETE FROM multimedia WHERE nombre_archivo = :nombre_archivo");
    $stmt->bindParam(':nombre_archivo', $nombre_archivo);
    $stmt->execute();

    echo "Imagen eliminada correctamente en la base de datos";
} catch (PDOException $e) {
    // Manejar errores
    echo "Error al eliminar la imagen en la base de datos: " . $e->getMessage();
}
?>
