<?php
$host = "localhost";
$database = "u478090426_redsen";
$username = "u478090426_redsentinel";
$password = "Andres2431.";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("set names utf8");
    return$conexion;
 
} catch (PDOException $e) {
    echo "Error en la conexión a la base de datos: " . $e->getMessage();
    die(); // Termina la ejecución del script si hay un error de conexión.
}
?>

