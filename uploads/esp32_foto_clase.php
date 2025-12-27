<?php
require_once('conex.php'); // Conexión a la BD

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mac = $_POST['mac'];
    $tipo = $_POST['tipo'];
    $nombre_archivo = $_POST['nombre_archivo'];
    $archivo = $_FILES['archivo']['tmp_name']; // Archivo temporal cargado

    try {
        // Leer el archivo como binario
        $fileData = file_get_contents($archivo);

        // Insertar en la tabla 'multimedia'
        $insertarMedia = $pdo->prepare("INSERT INTO multimedia(mac, tipo, nombre_archivo, archivo, fecha_creacion) VALUES(:mac, :tipo, :nombre_archivo, :archivo, NOW())");
        $insertarMedia->bindParam(':mac', $mac, PDO::PARAM_STR);
        $insertarMedia->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        $insertarMedia->bindParam(':nombre_archivo', $nombre_archivo, PDO::PARAM_STR);
        $insertarMedia->bindParam(':archivo', $fileData, PDO::PARAM_LOB);
        $insertarMedia->execute();

        $mensaje = "<div class='col-md-offset-4 col-md-4 alert alert-success text-center'>¡ARCHIVO AÑADIDO EXITOSAMENTE! <a href='ver_fotos.php'>VER AQUÍ</a></div>";
    } catch (PDOException $e) {
        $mensaje = "<div class='col-md-offset-4 col-md-4 alert alert-danger text-center'>¡EL ARCHIVO NO PUDO AGREGARSE! " . $e->getMessage() . "</div>";
    }
}
?>

<html lang="es">
<head>
    <title>Subir Archivo</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"/>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header>
        <div class="alert alert-info">
            <h3>Insertar Archivo en la BD</h3>
        </div>
    </header>

    <section>
        <?php echo $mensaje; ?>
    </section>
</body>
</html>

