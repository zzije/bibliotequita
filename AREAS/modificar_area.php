<?php
require '../conexion/CONECTAR_2.PHP';
$mensaje = '';
$areas = [];
$area = null;

// Función para cargar áreas desde la base de datos
function cargarAreas($conn) {
    $areas = [];
    $stmt = $conn->query("SELECT * FROM areas ORDER BY nombre");
    if ($stmt) {
        $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    return $areas;
}

// Cargar áreas iniciales
try {
    $areas = cargarAreas($conn);
} catch (Exception $e) {
    $mensaje = $e->getMessage();
}

// Seleccionar un área para editar
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id']) && !isset($_POST['nombre_area'])) {
    $id_area = $_POST['id'];
    $stmt = $conn->prepare("SELECT * FROM areas WHERE id = :id");
    $stmt->bindValue(':id', $id_area, PDO::PARAM_INT);
    $stmt->execute();
    $area = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$area) {
        $mensaje = "Área no encontrada.";
    }
}

// Guardar cambios de un área
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['nombre_area'], $_POST['codigo_area'], $_POST['Abreviado'], $_POST['id'])) {
    $id_area = $_POST['id'];
    $nombre_area = trim($_POST['nombre_area']);
    $codigo_area = trim($_POST['codigo_area']);
    $Abreviado = trim($_POST['Abreviado']);

    if (empty($nombre_area) || empty($codigo_area) || empty($Abreviado)) {
        $mensaje = "Por favor, complete todos los campos.";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE areas SET nombre = :nombre, codigo_dewey = :codigo_dewey, Abreviado = :abreviado WHERE id = :id");
            $stmt->bindValue(':nombre', $nombre_area, PDO::PARAM_STR);
            $stmt->bindValue(':codigo_dewey', $codigo_area, PDO::PARAM_STR);
            $stmt->bindValue(':abreviado', $Abreviado, PDO::PARAM_STR);
            $stmt->bindValue(':id', $id_area, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $mensaje = "¡Área modificada exitosamente!";
                // Recargar lista de áreas
                $areas = cargarAreas($conn);
                // Mantener el área modificada en el formulario
                $area = [
                    'id' => $id_area,
                    'nombre' => $nombre_area,
                    'codigo_dewey' => $codigo_area,
                    'Abreviado' => $Abreviado
                ];
            } else {
                $mensaje = "Error al modificar el área.";
            }
        } catch (PDOException $e) {
            if ($e->getCode() == '23000') {
                $mensaje = "Error: El área o su código ya existen en la base de datos.";
            } else {
                $mensaje = "Error al procesar la solicitud: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Modificar Área</title>
    <link rel="icon" href="../assets/img/icono.ico" type="image/x-icon">
    <style>
        body {
            background-color: #e8f5e9;
            font-family: Arial, sans-serif;
        }
        .container {
            text-align: center;
            width: 80%;
            margin: 50px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2e7d32;
            margin-bottom: 20px;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 20px;
        }
        input[type="text"], select {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 1rem;
            width: 100%;
        }
        .btn-primary {
            background-color: #2e7d32;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.3s;
        }
        .btn-primary:hover {
            background-color: #1b5e20;
        }
        .alert-success {
            background-color: #c8e6c9;
            color: #2e7d32;
            padding: 10px;
            border-radius: 5px;
            font-weight: bold;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            font-weight: bold;
        }
        footer {
            background-color: #052442;
            color: white;
            padding: 10px;
            text-align: center;
            margin-top: 20px;
        }
        a {
            display: inline-block;
            margin-top: 10px;
            color: #6c757d;
            text-decoration: none;
        }
        a:hover {
            color: #218838;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Modificar Área</h1>

    <?php if ($mensaje): ?>
        <div class="<?php echo (strpos($mensaje, 'Error') === false) ? 'alert-success' : 'alert-error'; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <!-- Selección de área -->
    <form method="post" action="">
        <select name="id" required>
            <option value="">Seleccione un Área</option>
            <?php foreach ($areas as $area_item): ?>
                <option value="<?php echo $area_item['id']; ?>" <?php if ($area && $area_item['id'] == $area['id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($area_item['nombre'] . " - " . $area_item['codigo_dewey'] . " - " . $area_item['Abreviado']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary">Modificar Área</button>
    </form>

    <!-- Formulario de edición -->
    <?php if ($area): ?>
        <form method="post" action="">
            <input type="hidden" name="id" value="<?php echo $area['id']; ?>" />
            <input type="text" name="nombre_area" value="<?php echo htmlspecialchars($area['nombre']); ?>" placeholder="Nombre del Área" required />
            <input type="text" name="codigo_area" value="<?php echo htmlspecialchars($area['codigo_dewey']); ?>" placeholder="Código del Área" required />
            <input type="text" name="Abreviado" value="<?php echo htmlspecialchars($area['Abreviado']); ?>" placeholder="Abreviatura" required />
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </form>
    <?php else: ?>
        <p>Por favor, seleccione un área para modificar.</p>
    <?php endif; ?>

    <div>
        <a href="../ingreso_bibliotecario_1.php">Volver a la página principal</a>
        <a href="areas.php" class="btn btn-success">Listado de Áreas</a>
    </div>
</div>

<footer>
  <?php include '../componentes/footer.html'; ?>
</footer>

</body>
</html>
