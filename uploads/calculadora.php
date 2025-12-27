<?php
require_once('conex.php');

// Obtener el símbolo desde la solicitud POST
$simbolo = isset($_POST['simbolo']) ? $_POST['simbolo'] : null;
$nombre = isset($_POST['nombre']) ? $_POST['nombre'] : null;
$numero = isset($_POST['numero']) ? $_POST['numero'] : null;

if (!$simbolo && !$nombre && !$numero) {
    // Si no se proporciona símbolo, nombre ni número atómico, devuelve un mensaje de error
    echo json_encode(array('error' => 'Debes proporcionar símbolo, nombre o número atómico para realizar la búsqueda.'));
    exit;
}

try {
    // Preparar la consulta SQL para buscar por símbolo, nombre o número atómico
    if ($simbolo) {
        // Usar BINARY para hacer una comparación sensible a mayúsculas y minúsculas
        $stmt = $pdo->prepare("SELECT nombre, numero FROM periodica WHERE BINARY simbolo = :simbolo");
        $stmt->bindParam(':simbolo', $simbolo);
    } elseif ($nombre) {
        $stmt = $pdo->prepare("SELECT nombre, numero FROM periodica WHERE nombre = :nombre");
        $stmt->bindParam(':nombre', $nombre);
    } elseif ($numero) {
        $stmt = $pdo->prepare("SELECT nombre, numero FROM periodica WHERE numero = :numero");
        $stmt->bindParam(':numero', $numero);
    } else {
        // Si no se proporciona ningún criterio, devuelve un error
        echo json_encode(array('error' => 'Debes proporcionar símbolo, nombre o número atómico para buscar.'));
        exit;
    }

    // Ejecutar la consulta
    $stmt->execute();

    // Verificar si se encontró un resultado
    if ($stmt->rowCount() > 0) {
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(array('success' => true, 'data' => $resultado));
    } else {
        // Mostrar un mensaje de error específico si la búsqueda es por símbolo
        if ($simbolo) {
            echo json_encode(array('error' => 'Digite correctamente el símbolo. verifique las mayusculas'));
        } else {
            echo json_encode(array('error' => 'No se encontró el elemento en la tabla.'));
        }
    }
} catch (PDOException $e) {
    // Manejar errores de conexión o consulta
    echo json_encode(array('error' => 'Error al buscar el elemento: ' . $e->getMessage()));
}
?>

