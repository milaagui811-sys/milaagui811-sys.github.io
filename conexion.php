<?php
$servidor = "localhost";
$usuario = "root"; // Cambia si es necesario
$password = "";    // Cambia si tienes contraseña
$bd = "escuela";

// Crear conexión
$conn = new mysqli($servidor, $usuario, $password, $bd);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
// Opcional: Establecer el juego de caracteres a UTF-8
$conn->set_charset("utf8");
// echo "Conexión exitosa"; // Solo para pruebas
?>