<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema Escolar</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #a3d8f4; /* Azul cielo */
            color: #333;
            text-align: center;
            margin: 0;
            padding: 0;
        }
        h1 {
            background-color: #1976d2;
            color: white;
            padding: 15px;
            margin: 0;
        }
        form {
            background: white;
            width: 400px;
            margin: 30px auto;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }
        input, select {
            width: 90%;
            padding: 8px;
            margin: 5px 0 15px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        input[type="submit"] {
            background-color: #1976d2;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        input[type="submit"]:hover {
            background-color: #1565c0;
        }
        .resultado {
            .resultado {
            background: #fff;
            width: 90%;
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            text-align: left;
}

        }
        .rojo { color: red; font-weight: bold; }
        .amarillo { color: #e6b800; font-weight: bold; }
        .verde { color: green; font-weight: bold; }
        .boton-descarga {
            display: inline-block;
            background: #1976d2;
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 10px;
        }
        .boton-descarga:hover {
            background: #1565c0;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        table th, table td {
            border: 1px solid #ccc;
            padding: 8px;
        }
        table th {
            background: #1976d2;
            color: white;
        }
    </style>
</head>
<body>

<h1>Sistema Escolar</h1>

<?php

// ---------- CONEXIÓN A MYSQL ----------
$conexion = new mysqli("localhost", "root", "", "escuela");
if ($conexion->connect_error) {
    die("<div class='resultado rojo'>Error de conexión: " . $conexion->connect_error . "</div>");
}

// ---------- FUNCIÓN PARA CALCULAR PROMEDIO ----------
function calcularPromedio($c1, $c2, $c3, $c4, $c5) {
    $promedio = ($c1 + $c2 + $c3 + $c4 + $c5) / 5;
    $promedio_redondeado = round($promedio, 1);
    if ($promedio_redondeado - floor($promedio_redondeado) >= 0.6) {
        $promedio_redondeado = ceil($promedio_redondeado);
    } else {
        $promedio_redondeado = floor($promedio_redondeado);
    }
    return [$promedio, $promedio_redondeado];
}

// ---------- MENÚ DE INICIO DE SESIÓN ----------
if (!isset($_SESSION['usuario'])) {
    ?>
    <form method="post" action="">
        <h3>Iniciar Sesión</h3>
        <label>¿QUIEN ERES?:</label><br>
        <select name="rol" required>
            <option value="">--Seleccionar--</option>
            <option value="alumno">Alumno</option>
            <option value="profesor">Profesor</option>
        </select><br>
        <input type="submit" name="continuar_rol" value="Continuar">
    </form>
    <?php
}

// ---------- FORMULARIO SEGÚN ROL ----------
if (isset($_POST['continuar_rol'])) {
    $rol = $_POST['rol'];
    $_SESSION['rol'] = $rol;

    if ($rol == 'alumno') {
        ?>
        <form method="post" action="">
            <h3>Inicio de Sesión Alumno</h3>
            <input type="text" name="num_control" placeholder="Número de Control" required><br>
            <input type="password" name="nip" placeholder="NIP" required><br>
            <input type="submit" name="login_alumno" value="Ingresar">
        </form>
        <?php
    } elseif ($rol == 'profesor') {
        ?>
        <form method="post" action="">
            <h3>Inicio de Sesión Profesor</h3>
            <input type="text" name="NOMBRE" placeholder="NOMBRE" required><br>
            <input type="submit" name="login_profesor" value="Ingresar">
        </form>
        <?php
    }
}

// ---------- LOGIN ALUMNO ----------
if (isset($_POST['login_alumno'])) {
    $_SESSION['usuario'] = $_POST['num_control'];
    echo "<div class='resultado verde'>Inicio de sesión exitoso como Alumno</div>";
    ?>
    <form method="post" action="">
        <h3>Menú del Estudiante</h3>
        <select name="actividad" required>
            <option value="">--Selecciona una actividad--</option>
            <option value="descargar_boleta">Descargar Boleta</option>
        </select><br>
        <input type="submit" name="continuar_actividad" value="Continuar">
    </form>
    <?php
}

// ---------- LOGIN PROFESOR ----------
if (isset($_POST['login_profesor'])) {
    $_SESSION['usuario'] = $_POST['NOMBRE']; // ← Guardar correctamente el nombre
    echo "<div class='resultado verde'>Haz iniciado sesión como profesor</div>";
    ?>
    <form method="post" action="">
        <h3>Menú del Profesor</h3>
        <select name="actividad" required>
            <option value="">--Selecciona una actividad--</option>
            <option value="funciones_php">Registrar Calificaciones de Alumnos</option>
            <option value="ver_registros">Ver registros de alumnos</option>
            <option value="otras_opciones">OTRAS OPCIONES</option>
        </select><br>
        <input type="submit" name="continuar_actividad_prof" value="Continuar">
    </form>
    <?php
}

// ---------- DESCARGAR BOLETA ----------
if (isset($_POST['continuar_actividad']) && $_POST['actividad'] == 'descargar_boleta') {
    echo "<div class='resultado'>";
    echo "<h3>Boleta del Alumno</h3>";
    echo "<p>Puedes visualizar tu boleta desde el siguiente enlace:</p>";
    echo "<a class='boton-descarga' href='descargar_boleta.php' target='_blank'>Ver Boleta PDF</a>";
    echo "</div>";
}

// ---------- PROFESOR: VER REGISTROS ----------
if (isset($_POST['continuar_actividad_prof']) && $_POST['actividad'] == 'ver_registros') {
    $resultado = $conexion->query("SELECT * FROM alumnos ORDER BY fecha_registro DESC");
    echo "<div class='resultado'>";
    echo "<h3>Registros de Alumnos</h3>";
    echo "<a class='boton-descarga' href='descargar_boleta_grupal.php' target='_blank'>
        Descargar PDF Grupal
      </a><br><br>";
    echo "<table><tr>
            <th>Matrícula</th><th>Nombre</th><th>Apellido</th>
            <th>Promedio</th><th>Redondeado</th><th>Resultado</th>
            <th>Fecha</th><th>Descargar Boleta</th>
          </tr>";
    while ($fila = $resultado->fetch_assoc()) {
        echo "<tr>
                <td>{$fila['matricula']}</td>
                <td>{$fila['nombre']}</td>
                <td>{$fila['apellido']}</td>
                <td>{$fila['promedio']}</td>
                <td>{$fila['promedio_redondeado']}</td>
                <td>{$fila['resultado']}</td>
                <td>{$fila['fecha_registro']}</td>
                <td>
                    <a class='boton-descarga' href='descargar_boleta.php?matricula={$fila['matricula']}' target='_blank'>
                        Descargar Boleta
                    </a>
                </td>
              </tr>";
    }
    echo "</table></div>";
}


// ---------- PROFESOR: FORMULARIO DE FUNCIONES ----------
if (isset($_POST['continuar_actividad_prof']) && $_POST['actividad'] == 'funciones_php') {
    ?>
    <form method="post" action="">
        <h3>QUE ACTIVIDAD QUE PUEDES REALIZAR:</h3>
        <label for="opcion">Selecciona la opción:</label><br>
        <select name="opcion" id="opcion" required>
            <option value="">--Seleccionar--</option>
            <option value="promedio">Calcular Promedio</option>
        </select>
        <br>
        <input type="submit" name="seleccionar" value="Continuar">
    </form>
    <?php
}

// ---------- PROFESOR: OTRAS OPCIONES ----------
if (isset($_POST['continuar_actividad_prof']) && $_POST['actividad'] == 'otras_opciones') {

    echo "<div class='resultado'>";
    echo "<h3>CÓDIGO QR GENERADO</h3>";

    echo "<p>Este código QR contiene la información guardada en la base de datos:</p>";

    // Mostrar la imagen del QR
    echo "<img src='generar_qr.php' width='250'>";

    echo "</div>";
}

// ---------- TABLA DE MULTIPLICAR ----------
if (isset($_POST['seleccionar']) && $_POST['opcion'] == 'multiplicar') {
    ?>
    <form method="post" action="">
        <h3>Tabla de Multiplicar</h3>
        <label>Ingresa el número:</label><br>
        <input type="number" name="numero" min="1" required><br>
        <input type="submit" name="generar_tabla" value="Generar Tabla">
    </form>
    <?php
}

// ---------- CALCULAR PROMEDIO ----------
if (isset($_POST['seleccionar']) && $_POST['opcion'] == 'promedio') {
    ?>
    <form method="post" action="">
        <h3>Calcular Promedio</h3>
        <input type="text" name="matricula" placeholder="Matrícula" required><br>
        <input type="text" name="nombre" placeholder="Nombre" required><br>
        <input type="text" name="apellido" placeholder="Apellido" required><br>
        <label>Ingresa 5 calificaciones:</label><br>
        <input type="number" step="0.01" name="c1" placeholder="MATEMATICAS" required><br>
        <input type="number" step="0.01" name="c2" placeholder="CIENCIAS" required><br>
        <input type="number" step="0.01" name="c3" placeholder="INFORMATICA" required><br>
        <input type="number" step="0.01" name="c4" placeholder="PROGRAMACION WEB" required><br>
        <input type="number" step="0.01" name="c5" placeholder="BASE DE DATOS" required><br>
        <input type="submit" name="calcular_promedio" value="Calcular Promedio">
    </form>
    <?php
}

if (isset($_POST['agregar_materia'])) {

    $nombre = $_POST['nombre_materia'];
    $clave = $_POST['clave_materia'];
    $descripcion = $_POST['descripcion_materia'];

    // Conexión
    $conexion = new mysqli("localhost", "root", "", "escuela");

    // Validación: evitar claves repetidas
    $verificar = $conexion->prepare("SELECT id FROM materias WHERE clave = ?");
    $verificar->bind_param("s", $clave);
    $verificar->execute();
    $resultado = $verificar->get_result();

    if ($resultado->num_rows > 0) {
        echo "<div class='resultado rojo'>La clave ya existe. Intenta otra.</div>";
    } else {
        // Inserción segura
        $stmt = $conexion->prepare("INSERT INTO materias (nombre, clave, descripcion) VALUES (?,?,?)");
        $stmt->bind_param("sss", $nombre, $clave, $descripcion);
        $stmt->execute();

        echo "<div class='resultado verde'>Materia agregada correctamente.</div>";
    }
}





// ---------- MOSTRAR TABLA ----------
if (isset($_POST['generar_tabla'])) {
    $num = $_POST['numero'];
    echo "<div class='resultado'><h3>Tabla del $num</h3>";
    for ($i = 1; $i <= 10; $i++) {
        echo "$num x $i = " . ($num * $i) . "<br>";
    }
    echo "</div>";
}

// ---------- GUARDAR PROMEDIO ----------
if (isset($_POST['calcular_promedio'])) {
    $matricula = $_POST['matricula'];
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $c1 = $_POST['c1'];
    $c2 = $_POST['c2'];
    $c3 = $_POST['c3'];
    $c4 = $_POST['c4'];
    $c5 = $_POST['c5'];

    list($promedio, $promedio_redondeado) = calcularPromedio($c1, $c2, $c3, $c4, $c5);

    if ($promedio_redondeado <= 5) {
        $resultado = "Reprobado";
    } elseif ($promedio_redondeado <= 6) {
        $resultado = "Segunda oportunidad";
    } else {
        $resultado = "Aprobado";
    }

    $stmt = $conexion->prepare("INSERT INTO alumnos (matricula, nombre, apellido, c1, c2, c3, c4, c5, promedio, promedio_redondeado, resultado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssddddddds", $matricula, $nombre, $apellido, $c1, $c2, $c3, $c4, $c5, $promedio, $promedio_redondeado, $resultado);
    $stmt->execute();
    echo "<div class='resultado verde'>Las calificaciones fueron guardadas correctamente en la base de datos.</div>";


    echo "<div class='resultado'>";
    echo "<h3>Resultados del Alumno</h3>";
    echo "<strong>Matrícula:</strong> $matricula<br>";
    echo "<strong>Nombre:</strong> $nombre $apellido<br>";
    echo "<strong>Promedio Final:</strong> $promedio<br>";
    echo "<strong>Promedio Redondeado:</strong> $promedio_redondeado<br>";
    echo "<strong>Resultado:</strong> $resultado<br><br>";
    echo "<a class='boton-descarga' href='descargar_boleta.php?matricula=$matricula' target='_blank'>Descargar Boleta</a>";
    echo "</div>";
}
?>

</body>
</html>
