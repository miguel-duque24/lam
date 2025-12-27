<?php
// Incluir el archivo de conexión
require_once('conex.php');

// Recibir los datos del ESP32
$macunica = $_POST['macunica'];
$info = $_POST['info']; // Tipo de datos: 'movement', 'no_movement' o 'by_date'

// Obtener los parámetros de paginación (si existen)
$limit = isset($_POST['limit']) ? intval($_POST['limit']) : 15; // Por defecto, 15 registros
$offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0; // Por defecto, inicio en 0

try {
    // Verificar si la macunica existe en la tabla movimiento
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM movimiento WHERE mac = :macunica");
    $stmt->bindParam(':macunica', $macunica);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['count'] > 0) {
        // Filtrar los datos según el valor de 'info'
        if ($info === 'by_date') {
            $date = $_POST['date'];
            $searchType = $_POST['search_type']; // Nuevo parámetro para el tipo de búsqueda

            // Definir la consulta según el tipo de búsqueda
            if ($searchType === 'movement') {
                $query = "SELECT mac, CASE WHEN val_movimiento = 1 THEN 'Movimiento' ELSE 'No movimiento' END AS val_movimiento, fecha 
                          FROM movimiento 
                          WHERE mac = :macunica AND val_movimiento = 1 AND DATE(fecha) = :date";
            } elseif ($searchType === 'no_movement') {
                $query = "SELECT mac, CASE WHEN val_movimiento = 1 THEN 'Movimiento' ELSE 'No movimiento' END AS val_movimiento, fecha 
                          FROM movimiento 
                          WHERE mac = :macunica AND val_movimiento = 0 AND DATE(fecha) = :date";
            } elseif ($searchType === 'all_data') {
                $query = "SELECT mac, CASE WHEN val_movimiento = 1 THEN 'Movimiento' ELSE 'No movimiento' END AS val_movimiento, fecha 
                          FROM movimiento 
                          WHERE mac = :macunica AND DATE(fecha) = :date";
            } else {
                echo json_encode(array("error" => "Tipo de búsqueda no válido"));
                exit();
            }

            // Agregar la limitación y el desplazamiento para la paginación
            $query .= " ORDER BY fecha DESC LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':macunica', $macunica);
            $stmt->bindParam(':date', $date);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);

        } elseif ($info === 'real_time') {
            // Datos en tiempo real (sin filtro de fecha)
            $query = "SELECT mac, CASE WHEN val_movimiento = 1 THEN 'Movimiento' ELSE 'No movimiento' END AS val_movimiento, fecha 
                      FROM movimiento 
                      WHERE mac = :macunica 
                      ORDER BY fecha DESC 
                      LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':macunica', $macunica);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);

        } else {
            // Condiciones para 'movement' o 'no_movement' en la última semana
            if ($info === 'movement') {
                $query = "SELECT mac, CASE WHEN val_movimiento = 1 THEN 'Movimiento' ELSE 'No movimiento' END AS val_movimiento, fecha 
                          FROM movimiento 
                          WHERE mac = :macunica AND val_movimiento = 1 AND fecha >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            } elseif ($info === 'no_movement') {
                $query = "SELECT mac, CASE WHEN val_movimiento = 1 THEN 'Movimiento' ELSE 'No movimiento' END AS val_movimiento, fecha 
                          FROM movimiento 
                          WHERE mac = :macunica AND val_movimiento = 0 AND fecha >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            } else {
                echo json_encode(array("error" => "Tipo de datos no válido"));
                exit();
            }

            // Agregar la limitación y el desplazamiento para la paginación
            $query .= " ORDER BY fecha DESC LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':macunica', $macunica);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        }

        // Ejecutar la consulta y obtener los resultados
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Retornar los datos como JSON
        echo json_encode($data);
    } else {
        echo json_encode(array("error" => "La mac ingresada no está en nuestra base de datos. Por favor, ingrese una válida."));
    }
} catch (PDOException $e) {
    echo json_encode(array("error" => "Error al consultar la base de datos: " . $e->getMessage()));
}
?>
