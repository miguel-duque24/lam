<?php
// Incluir el archivo de conexión
require_once('conex.php');

// Recibir los datos del cliente Flutter
$nombres = $_POST['nombres'];
$apellidos = $_POST['apellidos'];
$correo = $_POST['correo'];
$num_tele = $_POST['num_tele'];
$contrasena = $_POST['contrasena']; // Recibir la contraseña sin encriptar

try {
    // Verificar si se envió un archivo
    $archivo = null;
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] == UPLOAD_ERR_OK) {
        $archivo = fopen($_FILES['archivo']['tmp_name'], 'rb');
    }

    // Consulta SQL para verificar si el correo ya está registrado
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM usuario WHERE correo = :correo");
    $stmt_check->bindParam(':correo', $correo);
    $stmt_check->execute();
    $count = $stmt_check->fetchColumn();

    if ($count > 0) {
        // El correo ya está registrado
        echo json_encode(array("error" => "El correo ya está registrado. Por favor, utilice otro correo."));
    } else {
        // Generar un token único
        $sessionToken = uniqid();

        // Consulta SQL para insertar datos con o sin archivo
        $stmt_insert = $pdo->prepare(
            "INSERT INTO usuario (archivo, nombres, apellidos, correo, num_tele, contrasena, fecha_sys, session_token) 
             VALUES (:archivo, :nombres, :apellidos, :correo, :num_tele, :contrasena, NOW(), :sessionToken)"
        );

        // Bind de los parámetros
        if ($archivo) {
            $stmt_insert->bindParam(':archivo', $archivo, PDO::PARAM_LOB);
        } else {
            // Si no hay archivo, pasar NULL
            $stmt_insert->bindValue(':archivo', null, PDO::PARAM_NULL);
        }
        $stmt_insert->bindParam(':nombres', $nombres);
        $stmt_insert->bindParam(':apellidos', $apellidos);
        $stmt_insert->bindParam(':correo', $correo);
        $stmt_insert->bindParam(':num_tele', $num_tele);
        $stmt_insert->bindParam(':contrasena', $contrasena);
        $stmt_insert->bindParam(':sessionToken', $sessionToken);

        // Ejecutar la inserción
        $stmt_insert->execute();

        // Obtener el ID del usuario insertado
        $user_id = $pdo->lastInsertId();
        echo json_encode(array("user_id" => $user_id, "session_token" => $sessionToken));
    }
} catch (PDOException $e) {
    echo json_encode(array("error" => "Error de base de datos: " . $e->getMessage()));
}
?>

