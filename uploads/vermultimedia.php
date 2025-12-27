<?php
require_once('conex.php');

$macunica = $_POST['macunica'];
$info = $_POST['info'];
$date = isset($_POST['date']) ? $_POST['date'] : null; // Obtener la fecha si está disponible

// Obtener los parámetros de la solicitud para paginación
$limit = isset($_POST['limit']) ? intval($_POST['limit']) : 15; // Por defecto, 15
$offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0; // Por defecto, 0

try {
    // Verificar si la macunica existe en la tabla multimedia
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM multimedia WHERE mac = :macunica");
    $stmt->bindParam(':macunica', $macunica);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['count'] > 0) {
        $query = "SELECT id, mac, tipo, nombre_archivo, archivo, fecha_creacion FROM multimedia WHERE mac = :macunica";

        // Añadir condiciones según el valor de $info
        if ($info === 'last_week') {
            $query .= " AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
        } elseif ($info === 'by_date' && $date) {
            $query .= " AND DATE(fecha_creacion) = :date";
        }

        // Agregar el orden y la limitación
        $query .= " ORDER BY fecha_creacion DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':macunica', $macunica);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        
        // Solo añadir el parámetro de la fecha si es necesario
        if ($info === 'by_date' && $date) {
            $stmt->bindParam(':date', $date);
        }

        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Convertir el blob en una URL o una cadena base64 para evitar problemas
        foreach ($data as &$item) {
            $item['archivo'] = base64_encode($item['archivo']); // Convertir a base64 si es necesario
        }

        echo json_encode($data);
    } else {
        echo json_encode(array("error" => "La mac ingresada no está en nuestra base de datos. Por favor, ingrese una válida."));
    }
} catch (PDOException $e) {
    echo json_encode(array("error" => "Error al consultar la base de datos: " . $e->getMessage()));
}
?>
