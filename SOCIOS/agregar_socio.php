<?php
// Habilitar reporte de errores para desarrollo
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Inicializar variables
$mensaje = '';
$error = false;

// Incluir archivo de conexión
try {
    require '../conexion/CONECTAR_2.php';
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Verificar si se envió el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $anio = trim($_POST['anio'] ?? '');
    $division = trim($_POST['division'] ?? '');

    // Validaciones
    if (empty($nombre) || empty($apellido)) {
        $mensaje = "Error: Nombre y apellido son obligatorios.";
        $error = true;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($email)) {
        $mensaje = "Error: El formato del email no es válido.";
        $error = true;
    }

    if (!$error) {
        try {
            $sql = "INSERT INTO socios (nombre, apellido, email, telefono, direccion, anio, division) 
                    VALUES (:nombre, :apellido, :email, :telefono, :direccion, :anio, :division)";
            $stmt = $conn->prepare($sql);
            
            $stmt->execute([
                ':nombre' => $nombre,
                ':apellido' => $apellido,
                ':email' => $email,
                ':telefono' => $telefono,
                ':direccion' => $direccion,
                ':anio' => $anio,
                ':division' => $division
            ]);
            
            $mensaje = "¡Socio agregado exitosamente!";
        } catch (PDOException $e) {
            $error = true;
            if ($e->getCode() == '23000') {
                $mensaje = "Error: El email ya está registrado para otro socio.";
            } else {
                $mensaje = "Error al agregar el socio: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="../assets/img/icono.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Nuevo Socio</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f0f4f7;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            margin-top: 50px;
            background-color: #ffffff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
            max-width: 600px; /* Limitar el ancho máximo del contenedor */
            margin-left: auto;
            margin-right: auto;
        }
        h1 {
            color: #28a745;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5rem; /* Tamaño de fuente más grande */
        }
        label {
            color: #28a745;
            font-weight: bold;
        }
        input[type="text"], input[type="email"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            transition: border-color 0.3s; /* Animación para el borde */
        }
        input[type="text"]:focus, input[type="email"]:focus {
            border-color: #28a745; /* Cambiar el color del borde en el enfoque */
            outline: none; /* Quitar el borde predeterminado del navegador */
        }
        button {
            width: 100%;
            background-color: #28a745;
            color: white;
            padding: 12px;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s; /* Animación para el fondo */
        }
        button:hover {
            background-color: #218838;
        }
        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #6c757d;
            text-decoration: none;
            font-size: 1.1rem; /* Aumentar el tamaño de fuente del enlace */
        }
        a:hover {
            color: #218838;
        }
        footer {
            background-color: #343a40;
            color: white;
            padding: 20px;
            text-align: center;
            margin-top: 30px;
            position: relative;
            bottom: 0;
            width: 100%;
        }
        .logo {
            display: block;
            margin: 0 auto 20px; /* Centrar logo */
            width: 100px; /* Ancho fijo para el logo */
        }
    </style>
</head>
<body>

<div class="container">
    <img src="../assets/img/login.png" alt="Bibliotecario" class="logo">
    <h1>Agregar Nuevo Socio</h1>
    <form action="agregar_socio.php" method="POST">
        <div class="form-group">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" required class="form-control">
        </div>
        <div class="form-group">
            <label for="apellido">Apellido:</label>
            <input type="text" id="apellido" name="apellido" required class="form-control">
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required class="form-control">
        </div>
        <div class="form-group">
            <label for="telefono">Teléfono:</label>
            <input type="text" id="telefono" name="telefono"required class="form-control">
        </div>
        <div class="form-group">
            <label for="direccion">Dirección:</label>
            <input type="text" id="direccion" name="direccion"required class="form-control">
        </div>
        <div class="form-group">
            <label for="anio">Año:</label>
            <input type="text" id="anio"required name="anio" class="form-control">
        </div>
        <div class="form-group">
            <label for="direccion">Division:</label>
            <input type="text" id="division"required name="division" class="form-control">
        </div>
        <button type="submit">Agregar Socio</button>
    </form>
    <a href="../ingreso_bibliotecario_1.php">Volver a la página principal</a>
</div>

</head>
<body>

<?php if (!empty($mensaje)): ?>
<!-- Modal Bootstrap -->
<div class="modal fade" id="resultadoModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header <?php echo $error ? 'bg-danger' : 'bg-success'; ?> text-white">
        <h5 class="modal-title"><?php echo $error ? 'Error' : 'Éxito'; ?></h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <?php echo htmlspecialchars($mensaje); ?>
        <?php if ($error && strpos($mensaje, 'Error') !== false): ?>
          <p>Por favor, revisa los datos e intenta nuevamente.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function(){
        $('#resultadoModal').modal('show');
        setTimeout(function(){
            window.location.href = "../ingreso_bibliotecario_1.php";
        }, 3000);
    });
</script>
<?php endif; ?>

<footer>
    <?php /// include '../componentes/footer.html'; ?>
</footer>


<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function(){
    <?php if (!empty($mensaje)): ?>
        $('.toast').toast('show');
        setTimeout(function(){
            window.location.href = "../ingreso_bibliotecario_1.php";
        }, 3000);
    <?php endif; ?>
});
</script>

</body>
</html>
