<?php
require('fpdf186/fpdf.php');
require('phpqrcode/qrlib.php'); // <-- Librería QR obligatoria

if (!isset($_GET['matricula']) || empty($_GET['matricula'])) {
    die("Error: No se recibió la matrícula del alumno.");
}

$matricula = $_GET['matricula'];

// ========================
// CONEXIÓN BD
// ========================
$conexion = new mysqli("localhost", "root", "", "escuela");

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$sqlAlumno = "
    SELECT nombre, apellido, matricula, c1, c2, c3, c4, c5, promedio_redondeado
    FROM alumnos
    WHERE matricula = '$matricula'
";

$datos = $conexion->query($sqlAlumno);

if (!$datos || $datos->num_rows == 0) {
    die("Error: No existe ninguna boleta con la matrícula $matricula.");
}

$al = $datos->fetch_assoc();

// ======================================================
// GENERAR METADATOS PARA EL QR
// ======================================================
$infoQR = "
BOLETA DE CALIFICACIONES
Alumno: {$al['nombre']} {$al['apellido']}
Matrícula: {$al['matricula']}
Matemáticas: {$al['c1']}
Ciencias: {$al['c2']}
Informática: {$al['c3']}
Programación Web: {$al['c4']}
Base de Datos: {$al['c5']}
Promedio Final: {$al['promedio_redondeado']}
Fecha de emisión: ".date("d/m/Y")."
";

// Nombre temporal del archivo QR
$qrTemp = "qr_boleta_".$matricula.".png";

// Generar QR (tamaño mediano)
QRcode::png($infoQR, $qrTemp, QR_ECLEVEL_L, 5);
// MATERIAS Y CALIFICACIONES
$materiasCod = ['MAT', 'CIE', 'INF', 'PW', 'BD'];
$califs = [$al['c1'], $al['c2'], $al['c3'], $al['c4'], $al['c5']];

$graficaTemp = "grafica_".$matricula.".png";

$nombreCompleto = $al['nombre'] . " " . $al['apellido'];

generarGraficaCalificaciones($nombreCompleto, $materiasCod, $califs, $graficaTemp);


// =======================
// FUNCIÓN PARA GENERAR GRÁFICA PNG
// =======================
function generarGraficaCalificaciones($nombreAlumno, $materias, $calificaciones, $archivoSalida) {

    // Tamaño de la imagen
    $ancho = 600;
    $alto = 350;

    $img = imagecreatetruecolor($ancho, $alto);

    // ======== COLORES ========
    $blanco   = imagecolorallocate($img, 255, 255, 255);
    $negro    = imagecolorallocate($img, 0, 0, 0);
    $gris     = imagecolorallocate($img, 210, 210, 210);
    $verde    = imagecolorallocate($img, 50, 160, 70);
    $amarillo = imagecolorallocate($img, 235, 200, 30);
    $rojo     = imagecolorallocate($img, 230, 60, 60);
    $azulProm = imagecolorallocate($img, 30, 60, 200);

    // Fondo blanco
    imagefilledrectangle($img, 0, 0, $ancho, $alto, $blanco);

    // ======== TÍTULO ========
    $titulo = "Calificaciones de: " . strtoupper($nombreAlumno);
    imagestring($img, 5, ($ancho/2) - (imagefontwidth(5)*strlen($titulo)/2), 10, $titulo, $negro);

    // ======== ESCALA ========
    $baseY = 280;     // base del eje X
    $inicioX = 80;    // inicio del eje Y
    $espacio = 80;    // espacio entre barras

    // Líneas horizontales (cada 10 puntos)
    for ($i = 0; $i <= 100; $i += 10) {
        $y = $baseY - ($i * 2); // compresión vertical (100px → 200px)
        imageline($img, 50, $y, $ancho - 30, $y, $gris);

        // Etiquetas numéricas 0–100
        imagestring($img, 3, 15, $y - 7, $i, $negro);
    }

    // ======== DIBUJAR BARRAS ========
    foreach ($calificaciones as $i => $valor) {

        // Altura proporcional reducida (para que no tape el nombre)
        $altura = $valor * 2;  // 100 → 200px

        $x1 = $inicioX + ($espacio * $i);
        $x2 = $x1 + 40;
        $y1 = $baseY - $altura;
        $y2 = $baseY;

        // Color según calificación
        if ($valor < 60) {
            $color = $rojo;
        } elseif ($valor < 70) {
            $color = $amarillo;
        } else {
            $color = $verde;
        }

        // Barra
        imagefilledrectangle($img, $x1, $y1, $x2, $y2, $color);

        // Número de calificación encima
        imagestring($img, 4, $x1 + 8, $y1 - 15, $valor, $negro);

        // Etiqueta de materia
        imagestring($img, 4, $x1 + 3, $baseY + 10, $materias[$i], $negro);
    }

    // ======== LÍNEA DE PROMEDIO ========
    $prom = array_sum($calificaciones) / count($calificaciones);
    $yProm = $baseY - ($prom * 2);
    imageline($img, 50, $yProm, $ancho - 30, $yProm, $azulProm);

    // Texto de promedio
    imagestring($img, 4, $ancho - 120, $yProm - 15, "Prom: " . round($prom, 1), $azulProm);

    // Guardar imagen
    imagepng($img, $archivoSalida);
    imagedestroy($img);
}

// ======================================================
// CREAR PDF
// ======================================================
$pdf = new FPDF('P','mm','Letter');
$pdf->AddPage();

$pdf->SetMargins(15, 15, 15);

$pdf->SetFont('Arial','B',16);
$pdf->Cell(0, 7, utf8_decode('BOLETA DE CALIFICACIONES'), 0, 1, 'C');
$pdf->Ln(4);

// DATOS GENERALES
$pdf->SetFont('Arial','',12);
$pdf->Cell(40, 7, utf8_decode('Alumno:'), 0, 0);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(120, 7, utf8_decode($al['nombre'].' '.$al['apellido']), 0, 1);

$pdf->SetFont('Arial','',12);
$pdf->Cell(40, 7, utf8_decode('Matrícula:'), 0, 0);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(120, 7, utf8_decode($al['matricula']), 0, 1);

$pdf->Ln(5);

// TABLA
$pdf->SetFont('Arial','B',12);
$pdf->SetFillColor(230,230,230);

$pdf->Cell(40, 10, 'CLAVE', 1, 0, 'C', true);
$pdf->Cell(100, 10, 'ASIGNATURA', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'CALIFICACION', 1, 1, 'C', true);

$pdf->SetFont('Arial','',12);

$materias = [
    ['MAT01','MATEMÁTICAS', $al['c1']],
    ['CIE01','CIENCIAS', $al['c2']],
    ['INF01','INFORMÁTICA', $al['c3']],
    ['PW01','PROGRAMACIÓN WEB', $al['c4']],
    ['BD01','BASE DE DATOS', $al['c5']],
];

foreach ($materias as $m) {
    $pdf->Cell(40, 10, $m[0], 1, 0, 'C');
    $pdf->Cell(100, 10, utf8_decode($m[1]), 1, 0, 'L');
    $pdf->Cell(40, 10, $m[2], 1, 1, 'C');
}

$pdf->Ln(2);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(40, 10, 'PROMEDIO', 1, 0, 'C');
$pdf->SetFont('Arial','',12);
$pdf->Cell(140, 10, number_format($al['promedio_redondeado'],3), 1, 1, 'C');

// ======================================================
// AGREGAR CÓDIGO QR AL PDF
// ======================================================
$pdf->Ln(10);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0, 7, 'VERIFICACION QR:', 0, 1);

$pdf->Image($qrTemp, 150, 160, 40, 40); 
// posición X=150, Y=160, ancho=40mm
$pdf->Image($graficaTemp, 20, 140, 100, 90);

// ============================
// FIRMA DE LA COORDINADORA
// ============================

$pdf->Ln(100); // Ajusta el espacio para no tapar gráfica/QR

// Línea de firma
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(0, 6, '_______________________________', 0, 1, 'C');

// Texto de cargo
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, utf8_decode('COORDINADORA ACADÉMICA'), 0, 1, 'C');

// ======================================================
// PIE DE PÁGINA
// ======================================================

// Mostrar PDF
$pdf->Output("I", "boleta_$matricula.pdf");

// Eliminar QR temporal
unlink($qrTemp);
unlink($graficaTemp);

?>
