<?php
require_once('conex.php');

$usuario_id = $_POST['usuario_id'];
$contrasena = $_POST['contrasena'];

try {
    $stmt = $pdo->prepare("SELECT contrasena FROM usuario WHERE id = :usuario_id");
    $stmt->bindParam(':usuario_id', $usuario_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $hashed_contrasena = hash('sha256', $contrasena);
        if ($hashed_contrasena === $result['contrasena']) {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("DELETE FROM aggsensor WHERE usuario_id = :usuario_id");
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();

            $stmt = $pdo->prepare("DELETE FROM usuario WHERE id = :usuario_id");
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();

            $pdo->commit();

            echo json_encode(array('mensaje' => 'Usuario eliminado correctamente'));
        } else {
            echo json_encode(array('error' => 'Contraseña incorrecta. No se pudo eliminar el usuario.'));
        }
    } else {
        echo json_encode(array('error' => 'Usuario no encontrado.'));
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(array('error' => 'Error al eliminar los datos: ' . $e->getMessage()));
}
?>
