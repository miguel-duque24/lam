<?php
// Incluir el archivo de conexión
require_once('conex.php');

try {
    // Verificar si usuario_id ha sido proporcionado
    if (isset($_POST['usuario_id'])) {
        $usuario_id = $_POST['usuario_id'];

        // Obtener los parámetros de la solicitud para paginación
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 15;
        $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

        // Preparar la consulta SQL para obtener la MAC única y la información de los sensores del usuario específico con límite y desplazamiento
        $stmt = $pdo->prepare("SELECT info, macunica FROM aggsensor WHERE usuario_id = :usuario_id LIMIT :limit OFFSET :offset");
        $stmt->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        // Obtener los resultados como un array asociativo
        $sensores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Convertir el array asociativo a JSON y devolverlo
        echo json_encode($sensores);
    } else {
        echo json_encode(['error' => 'usuario_id no proporcionado']);
    }
} catch (PDOException $e) {
    // Manejar errores
    echo json_encode(['error' => 'Error al obtener los sensores: ' . $e->getMessage()]);
}
?>
