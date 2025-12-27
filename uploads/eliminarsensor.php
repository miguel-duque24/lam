<?php
require_once('conex.php');

$macunica = $_POST['macunica']; // Recibe la macunica del sensor a eliminar

try {
    // Eliminar el sensor de la tabla aggsensor utilizando la macunica recibida
    $stmt = $pdo->prepare("DELETE FROM aggsensor WHERE macunica = :macunica");
    $stmt->bindParam(':macunica', $macunica);
    $stmt->execute();

    echo "Sensor eliminado correctamente en la base de datos";
} catch (PDOException $e) {
    // Manejar errores
    echo "Error al eliminar el sensor en la base de datos: " . $e->getMessage();
}
?>
