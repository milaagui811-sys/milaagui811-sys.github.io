<?php
// ==============================================================================
// 1. INCLUSIÓN DE LIBRERÍAS
// ==============================================================================
require('fpdf186/fpdf.php'); 
require('fpdf_rotate.php');
// *** ASEGÚRATE DE QUE ESTA RUTA SEA CORRECTA ***
require('phpqrcode/qrlib.php'); 

// ==============================================================================
// 2. CONEXIÓN A BASE DE DATOS
// ==============================================================================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "escuela"; 

$conexion = new mysqli($servername, $username, $password, $dbname);
if ($conexion->connect_error) { exit("Error de conexión: " . $conexion->connect_error); }

// ==============================================================================
// 3. OBTENER MATERIAS
// ==============================================================================
$sql_materias = "SELECT nombre FROM materias LIMIT 5"; 
$resultado_materias = $conexion->query($sql_materias);
$nombres_materias = [];
if ($resultado_materias && $resultado_materias->num_rows > 0) {
    while ($fila = $resultado_materias->fetch_assoc()) { $nombres_materias[] = $fila['nombre']; }
}
if (count($nombres_materias) < 5) {
    $nombres_materias = ["MATEMATICAS", "CIENCIAS", "INFORMATICA", "PROGRAMACION WEB", "BASE DE DATOS"];
}

// ==============================================================================
// 4. OBTENER ALUMNOS Y PROMEDIOS
// ==============================================================================
$sql_alumnos = "SELECT matricula, CONCAT(nombre, ' ', apellido) AS nombre_completo, c1, c2, c3, c4, c5 FROM alumnos ORDER BY matricula ASC LIMIT 25";
$resultado_alumnos = $conexion->query($sql_alumnos);

$alumnos = [];
$datos_grafica = [];
$suma_promedios_grupales = 0;

if ($resultado_alumnos && $resultado_alumnos->num_rows > 0) {
    while ($fila = $resultado_alumnos->fetch_assoc()) {
        $sum = $fila['c1'] + $fila['c2'] + $fila['c3'] + $fila['c4'] + $fila['c5'];
        $promedio = $sum / 5;
        $fila['promedio'] = number_format($promedio, 1);
        $suma_promedios_grupales += $promedio;
        $nombre_corto = explode(' ', $fila['nombre_completo'])[0];
        $datos_grafica[] = ['nombre' => utf8_decode($nombre_corto), 'promedio' => (float)$fila['promedio']];
        $alumnos[] = $fila;
    }
}
$conexion->close();

$total_alumnos = count($alumnos);
$promedio_grupal = ($total_alumnos > 0) ? number_format($suma_promedios_grupales / $total_alumnos, 2) : 0;

// ==============================================================================
// 5. CLASE PDF (GRÁFICA)
// ==============================================================================
class PDF extends PDF_Rotate
{
    function GraficaBarras($data, $ejeX_titulo, $ejeY_titulo, $ancho_grafica, $alto_grafica)
    {
        $auto_page_break = $this->AutoPageBreak;
        $this->SetAutoPageBreak(false);

        // Coordenadas base de la gráfica (IMPORTANTE PARA POSICIONAR EL QR LUEGO)
        $x0 = 20; 
        $y0 = 35; 

        $this->SetFont('Arial', 'B', 12);
        $this->SetXY($x0, $y0 - 12);
        $this->Cell($ancho_grafica, 10, utf8_decode('Gráfica de Promedios por Alumno'), 0, 1, 'C');
        
        $escala = $alto_grafica / 10; 
        $num_barras = count($data);
        if ($num_barras > 0) {
            $ancho_barras = ($ancho_grafica - 20) / ($num_barras); 
            if($ancho_barras > 15) $ancho_barras = 15;
        } else { $ancho_barras = 10; }
        $espacio_entre_barras = 5;

        $this->SetLineWidth(0.5);
        $this->Line($x0, $y0, $x0, $y0 + $alto_grafica); 
        $this->Line($x0, $y0 + $alto_grafica, $x0 + $ancho_grafica, $y0 + $alto_grafica); 

        $this->SetFont('Arial', '', 8);
        $this->Text($x0 - 8, $y0 + 3, '10');
        $this->SetDrawColor(200, 200, 200); 
        $this->Line($x0, $y0, $x0 + $ancho_grafica, $y0);
        $this->Text($x0 - 6, $y0 + ($alto_grafica / 2) + 1, '5');
        $this->Line($x0, $y0 + ($alto_grafica / 2), $x0 + $ancho_grafica, $y0 + ($alto_grafica / 2));
        $this->Text($x0 - 6, $y0 + $alto_grafica + 1, '0');
        $this->SetDrawColor(0, 0, 0); 

        $current_x = $x0 + 5; 
        foreach ($data as $item) {
            $promedio = $item['promedio'];
            if($promedio > 10) $promedio = 10;
            $altura_barra = $promedio * $escala;
            $this->SetFillColor(100, 150, 255);
            $this->Rect($current_x, $y0 + $alto_grafica - $altura_barra, $ancho_barras, $altura_barra, 'F');
            $this->SetFont('Arial', 'B', 7);
            $texto_val = number_format($promedio, 1);
            $ancho_txt = $this->GetStringWidth($texto_val);
            $this->Text($current_x + ($ancho_barras/2) - ($ancho_txt/2), $y0 + $alto_grafica - $altura_barra - 2, $texto_val);
            $this->SetFont('Arial', '', 7);
            $label_x = $current_x + ($ancho_barras / 2) + 1;
            $label_y = $y0 + $alto_grafica + 3;
            $this->Rotate(45, $label_x, $label_y);
            $this->Text($label_x, $label_y, $item['nombre']);
            $this->Rotate(0); 
            $current_x += $ancho_barras + $espacio_entre_barras;
        }
        $this->SetFont('Arial', 'B', 8);
        $this->SetXY($x0, $y0 + $alto_grafica + 25);
        $this->Cell($ancho_grafica, 5, utf8_decode($ejeX_titulo), 0, 0, 'C');
        $this->Rotate(90, $x0 - 10, $y0 + $alto_grafica / 2);
        $this->Text($x0 - 10, $y0 + $alto_grafica / 2, utf8_decode($ejeY_titulo));
        $this->Rotate(0);
        $this->SetAutoPageBreak($auto_page_break);
    }
}

// ==============================================================================
// 6. GENERACIÓN DEL CÓDIGO QR
// ==============================================================================
$metadatos = array(
    "institucion" => "UNIVERSIDAD TUXTEPEC",
    "reporte" => "Semestral - Ing. Sistemas",
    "fecha_emision" => date("Y-m-d H:i:s"),
    "total_alumnos" => $total_alumnos,
    "promedio_grupal" => $promedio_grupal,
    "nota" => "Este QR valida los datos de la grafica adjunta."
);
$json_metadatos = json_encode($metadatos, JSON_UNESCAPED_UNICODE);
$archivo_qr = 'temp_qr_reporte.png';
QRcode::png($json_metadatos, $archivo_qr, QR_ECLEVEL_L, 3, 2);

// ==============================================================================
// 7. GENERACIÓN DEL PDF
// ==============================================================================
$pdf = new PDF('L', 'mm', 'Letter'); 
$pdf->AddPage();
$pdf->SetFont('Arial', '', 8); 

$ancho_pagina = 250; 
$alto_fila = 5; 
$alto_cabecera_vertical = 35; 
$ancho_col_np = 10; $ancho_col_matricula = 20; $ancho_col_nombre = 70;
$nombres_materias_y_promedio = $nombres_materias;
$nombres_materias_y_promedio[] = "PROMEDIO"; 
$num_columnas_calif = count($nombres_materias_y_promedio);
$ancho_col_calif = ($ancho_pagina - $ancho_col_np - $ancho_col_matricula - $ancho_col_nombre) / $num_columnas_calif;

// --- PÁGINA 1: TABLA (EL QR FUE REMOVIDO DE AQUÍ) ---
$pdf->SetFillColor(230, 230, 230); 
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell($ancho_pagina, 6, 'REPORTE SEMESTRAL', 1, 1, 'C', true); 

$pdf->SetFont('Arial', '', 8);
$pdf->Cell(55, 5, utf8_decode('Licenciatura: Ingeniería en Sistemas'), 'L', 0, 'L');
$pdf->Cell(60, 5, 'Cuatrimestre: Primero', 0, 0, 'L');
$pdf->Cell(45, 5, 'Grupo: A', 0, 0, 'L');
$pdf->Cell(90, 5, 'Modalidad: Mixta', 'R', 1, 'L');
$pdf->Line($pdf->GetX(), $pdf->GetY(), $pdf->GetX() + $ancho_pagina, $pdf->GetY()); 

$pdf->SetY($pdf->GetY() + 0.1); 
$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell($ancho_col_np, $alto_cabecera_vertical, 'N/P', 1, 0, 'C');
$pdf->Cell($ancho_col_matricula, $alto_cabecera_vertical, 'MATRICULA', 1, 0, 'C');
$pdf->Cell($ancho_col_nombre, $alto_cabecera_vertical, 'NOMBRE DEL ALUMNO', 1, 0, 'C');

foreach ($nombres_materias_y_promedio as $nombre) {
    $x = $pdf->GetX(); $y = $pdf->GetY();
    $pdf->Rect($x, $y, $ancho_col_calif, $alto_cabecera_vertical);
    $pdf->Rotate(90, $x + $ancho_col_calif/2, $y + $alto_cabecera_vertical/2);
    $ancho_texto = $pdf->GetStringWidth(utf8_decode($nombre));
    $pdf->SetXY($x + $ancho_col_calif/2 - $alto_cabecera_vertical/2, $y + $ancho_col_calif/2 - $ancho_texto/2);
    $pdf->Cell($alto_cabecera_vertical, $ancho_col_calif, utf8_decode($nombre), 0, 0, 'C');
    $pdf->Rotate(0); $pdf->SetXY($x + $ancho_col_calif, $y);
}
$pdf->Ln(); 

$pdf->SetFont('Arial', '', 7);
$contador = 0;
$materias_campos = ['c1', 'c2', 'c3', 'c4', 'c5']; 
foreach ($alumnos as $alumno) {
    $contador++;
    $pdf->Cell($ancho_col_np, $alto_fila, $contador, 1, 0, 'C');
    $pdf->Cell($ancho_col_matricula, $alto_fila, $alumno['matricula'], 1, 0, 'C');
    $pdf->Cell($ancho_col_nombre, $alto_fila, utf8_decode($alumno['nombre_completo']), 1, 0, 'L'); 
    foreach ($materias_campos as $campo) { $pdf->Cell($ancho_col_calif, $alto_fila, trim($alumno[$campo]), 1, 0, 'C'); }
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell($ancho_col_calif, $alto_fila, $alumno['promedio'], 1, 0, 'C', true);
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Ln();
}
$filas_restantes = 25 - count($alumnos);
for ($i = 0; $i < $filas_restantes; $i++) {
    $contador++;
    $pdf->Cell($ancho_col_np, $alto_fila, $contador, 1, 0, 'C');
    $pdf->Cell($ancho_col_matricula, $alto_fila, '', 1, 0, 'C');
    $pdf->Cell($ancho_col_nombre, $alto_fila, '', 1, 0, 'L');
    for ($j = 0; $j < $num_columnas_calif; $j++) { $pdf->Cell($ancho_col_calif, $alto_fila, '', 1, 0, 'C'); }
    $pdf->Ln();
}

$pdf->SetY($pdf->GetY() + 5); 
$pdf->SetFont('Arial', '', 8);
$pdf->Cell($ancho_pagina, 5, utf8_decode('SAN JUAN BAUTISTA TUXTEPEC, OAX, A 13 DE DICIEMBRE DE 2025'), 0, 1, 'C');
$pdf->SetY($pdf->GetY() + 15);
$ancho_firma = $ancho_pagina / 2;
$pdf->Cell($ancho_firma, 5, '________________________________', 0, 0, 'C');
$pdf->Cell($ancho_firma, 5, '________________________________', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell($ancho_firma, 5, 'DIRECTORA GENERAL', 0, 0, 'C');
$pdf->Cell($ancho_firma, 5, utf8_decode('COORDINADORA ACADÉMICA'), 0, 1, 'C');

// ==============================================================================
// --- PÁGINA 2: GRÁFICA Y QR (SECCIÓN MODIFICADA) ---
// ==============================================================================
if (!empty($datos_grafica)) {
    $pdf->AddPage();
    
    // 1. Dibujar la Gráfica
    $ancho_grafica = 160;
    $alto_grafica = 90;
    // La gráfica empieza internamente en X=20, Y=35 y termina en X=180
    $pdf->GraficaBarras($datos_grafica, 'Alumnos', 'Promedio (0 - 10)', $ancho_grafica, $alto_grafica);

    // 2. Insertar el QR al lado derecho de la gráfica
    // Cálculo de posición: Margen izquierdo (20) + Ancho gráfica (160) + Espacio (10) = 190
    $qr_x = 20 + $ancho_grafica + 10; // Posición X = 190
    $qr_y = 40; // Alineado con la parte superior del área de las barras
    $qr_size = 30; // Tamaño del QR (cuadrado 30x30mm)

    // Insertar la imagen del QR
    $pdf->Image($archivo_qr, $qr_x, $qr_y, $qr_size, $qr_size);

    // Texto explicativo debajo del QR
    $pdf->SetXY($qr_x, $qr_y + $qr_size + 2); // Debajo del QR
    $pdf->SetFont('Arial', 'B', 8);
    // MultiCell permite saltos de línea automáticos en un ancho definido
    $pdf->MultiCell($qr_size, 4, utf8_decode("Escanea para ver\nmetadatos y validar\nla gráfica."), 0, 'C');
}

// --- SALIDA Y LIMPIEZA ---
$pdf->Output('I', 'ReporteSemestral_QR_Grafica.pdf'); 
if (file_exists($archivo_qr)) { unlink($archivo_qr); }
?>