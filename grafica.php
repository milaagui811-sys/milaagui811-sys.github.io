<?php
$materia = $_GET['materia'] ?? '';
$conexion = new mysqli("localhost", "root", "", "escuela");
$result = $conexion->query("SELECT nombre, promedio_redondeado FROM alumnos WHERE materia='$materia'");

$data = [];
while($r = $result->fetch_assoc()){
    $data[$r['nombre']] = $r['promedio_redondeado'];
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Gráfica - <?php echo htmlspecialchars($materia); ?></title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body style="background:#f5f5f5;text-align:center;">
<h2>Gráfica de <?php echo htmlspecialchars($materia); ?></h2>
<canvas id="grafica" width="400" height="200"></canvas>
<script>
const ctx = document.getElementById('grafica');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?php echo json_encode(array_keys($data)); ?>,
    datasets: [{
      label: 'Promedio',
      data: <?php echo json_encode(array_values($data)); ?>,
      backgroundColor: ['#f44336','#4caf50','#2196f3','#ff9800','#9c27b0']
    }]
  },
  options: {
    scales: { y: { beginAtZero: true, max: 10 } }
  }
});
</script>
</body>
</html>
