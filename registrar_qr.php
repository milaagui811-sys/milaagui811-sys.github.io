<?php
// registrar_qr.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 1) Datos de conexión
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "escuela";

// 2) Conexión
$conexion = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conexion->connect_error) {
    die("ERROR al conectar: " . $conexion->connect_error);
}

$conexion->set_charset("utf8");

// 3) Verificar que venga un ID por URL
if (!isset($_GET['id'])) {
    die("ERROR: No se recibió el ID del alumno.");
}

$id_alumno = intval($_GET['id']); // evitar inyección

// 4) Valor fijo que quieres guardar
$valor_qr = 1;

// 5) Actualizar la tabla alumnos
$stmt = $conexion->prepare("
    UPDATE alumnos 
    SET registro_qr = ? 
    WHERE id = ?
");

if (!$stmt) {
    die("ERROR preparando consulta: " . $conexion->error);
}

$stmt->bind_param("ii", $valor_qr, $id_alumno);

if ($stmt->execute()) {

    echo "<!doctype html><html><head><meta charset='utf-8'><title>Registro QR</title></head><body>";

    // Mostrar el número 1 al escanear
    echo "<h1 style='font-size:80px; text-align:center; color:green;'>1</h1>";

    echo "<p style='text-align:center;'>Registro guardado correctamente.</p>";

    echo "</body></html>";

} else {
    echo "ERROR al actualizar: " . $stmt->error;
}


$stmt->close();
$conexion->close();
?>
