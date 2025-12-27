<?php
require_once('conex.php');

$macunica = $_POST['macunica'];
$info = $_POST['info'];
$usuario_id = $_POST['usuario_id']; // Asumiendo que recibes el ID del usuario

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM listsensores WHERE macsensor = :macunica");
    $stmt->bindParam(':macunica', $macunica);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['count'] > 0) {
        $stmt = $pdo->prepare("INSERT INTO aggsensor (macunica, info, fecha, usuario_id) VALUES (:macunica, :info, NOW(), :usuario_id)");
        $stmt->bindParam(':macunica', $macunica);
        $stmt->bindParam(':info', $info);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->execute();
        echo "Sensor agregado correctamente";
    } else {
        echo "La MAC ingresada no está en nuestra base de datos. Por favor, ingrese una válida.";
    }
} catch (PDOException $e) {
    echo "Error al insertar datos en la base de datos: " . $e->getMessage();
}
?>

