<?php
// Incluir el archivo de conexión
require_once('conex.php');

// Recibir los datos del ESP32
$mac = $_POST['mac'];
$valMovimiento = $_POST['val_movimiento'];

try {
    // Preparar la consulta SQL para insertar los datos
    $stmt = $pdo->prepare("INSERT INTO movimiento (mac, val_movimiento, fecha) VALUES (:mac, :valMovimiento, NOW())");

    // Bind de los parámetros para la inserción
    $stmt->bindParam(':mac', $mac);
    $stmt->bindParam(':valMovimiento', $valMovimiento);

    // Ejecutar la consulta de inserción
    $stmt->execute();

    // Obtener el último dato insertado
    $stmtSelect = $pdo->prepare("SELECT * FROM movimiento WHERE mac = :mac AND val_movimiento = :valMovimiento ORDER BY id DESC LIMIT 1");
    $stmtSelect->bindParam(':mac', $mac);
    $stmtSelect->bindParam(':valMovimiento', $valMovimiento);
    $stmtSelect->execute(); // Ejecutar la consulta de selección

    $ultimoDato = $stmtSelect->fetch(PDO::FETCH_ASSOC);

    // Devolver el último dato insertado como respuesta
    echo json_encode($ultimoDato);
} catch (PDOException $e) {
    // Manejar errores
    echo json_encode(array('error' => $e->getMessage()));
}
?>
