<?php
require_once('conex.php');

$macunica = $_POST['macunica'];
$timeFilter = $_POST['time_filter'] ?? null;

try {
    // Consulta base
    $query = "SELECT fecha, val_movimiento 
              FROM movimiento 
              WHERE mac = :macunica AND val_movimiento = 1";

    // Aplicar filtros de tiempo
    if ($timeFilter === 'last_week') {
        $query .= " AND fecha >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
    } elseif ($timeFilter === 'last_one_month') {
        $query .= " AND fecha >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
    } elseif ($timeFilter === 'last_four_months') {
        $query = "SELECT 
                      DATE_FORMAT(fecha, '%Y-%m') AS mes, 
                      COUNT(*) AS total_movimientos 
                  FROM movimiento 
                  WHERE mac = :macunica 
                    AND val_movimiento = 1 
                    AND fecha >= DATE_SUB(NOW(), INTERVAL 4 MONTH)
                  GROUP BY mes
                  ORDER BY mes ASC";
    }

    // Ordenar resultados por fecha descendente para los primeros casos
    if ($timeFilter !== 'last_four_months') {
        $query .= " ORDER BY fecha DESC";
    }

    // Preparar y ejecutar consulta
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':macunica', $macunica);
    $stmt->execute();

    // Obtener resultados
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Enviar respuesta en JSON
    echo json_encode($result);

} catch (PDOException $e) {
    // Manejar errores
    echo json_encode(["message" => "Error: " . $e->getMessage()]);
}
?>