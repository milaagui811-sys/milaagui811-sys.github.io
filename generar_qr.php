<?php
require 'phpqrcode/qrlib.php';

// Valor fijo que quieres dentro del QR
$valor_qr = "1";

// Generar QR con ese valor
QRcode::png($valor_qr, false, QR_ECLEVEL_H, 8);
?>
