<?php
require '../conexion/CONECTOR.PHP';

$material_seleccionado = null;
$datos_qr = '';
$mensaje_error = '';

// Manejar búsqueda del material
if (isset($_POST['buscar'])) {
    $busqueda = trim($_POST['busqueda']);

    if (!empty($busqueda)) {
        $sql = "SELECT * FROM materiales WHERE titulo LIKE :busqueda";
        $stmt = $conn->prepare($sql);
        $param = '%' . $busqueda . '%';
        $stmt->bindParam(':busqueda', $param, PDO::PARAM_STR);

        try {
            $stmt->execute();
            $material_seleccionado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($material_seleccionado) {
                $datos_qr = "ID: " . $material_seleccionado['id'] . "\n";
                $datos_qr .= "Título: " . $material_seleccionado['titulo'] . "\n";
                $datos_qr .= "Autor: " . $material_seleccionado['autor'] . "\n";
                $datos_qr .= "Año: " . $material_seleccionado['anio_publicacion'] . "\n";
                $datos_qr .= "Código: " . $material_seleccionado['codigo'] . "\n";
                $datos_qr .= "Editorial: " . $material_seleccionado['editorial'] . "\n";
                $datos_qr .= "Ubicación: " . $material_seleccionado['clasificacion_fisica'];
            } else {
                $mensaje_error = "<p style='color:red;'>No se encontró material con ese título.</p>";
            }
        } catch (PDOException $e) {
            $mensaje_error = "<p style='color:red;'>Error en la búsqueda: " . $e->getMessage() . "</p>";
        }
    } else {
        $mensaje_error = "<p style='color:red;'>Ingrese un título para buscar.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<link rel="icon" href="img/icono.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Libros - Biblioteca</title>
    <style>
/* Estilos generales de la página */
html, body {
    height: 100%;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f4f6f8;
    color: #444;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

/* Estilos para enlaces */
a {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #6c757d;
    text-decoration: none;
    font-size: 1.1rem;
}

a:hover {
    color: #218838;
}

/* Estilos del contenedor principal */
.container {
    background-color: #ffffff;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
    max-width: 600px;
    width: 100%;
    text-align: center;
    margin: 30px auto;
}

h1 {
    color: #2e7d32;
    font-size: 2em;
    margin-bottom: 20px;
}

form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

input[type="text"], input[type="number"] {
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    width: 100%;
    font-size: 16px;
}

/* Estilos para botones */
input[type="submit"], #downloadBtn, .btn-primary {
    background-color: #28a745;
    color: white;
    padding: 14px 24px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 18px;
    font-weight: bold;
    transition: background-color 0.3s ease, transform 0.2s ease;
}

input[type="submit"]:hover, #downloadBtn:hover, .btn-primary:hover {
    background-color: #218838;
    transform: scale(1.05);
}

input[type="submit"]:active, #downloadBtn:active, .btn-primary:active {
    transform: scale(0.98);
}

/* Estilos para el contenedor de código QR */
#qrcode-container {
    margin-top: 30px;
    padding: 20px;
    background-color: #e9f5ff;
    border-radius: 10px;
    border: 1px solid #b0bec5;
    max-width: 300px;
    margin-left: auto;
    margin-right: auto;
}

#qrcode {
    width: 100%;
    height: auto;
}

#downloadBtn {
    margin-top: 15px;
}

/* Estilos para el texto del QR */
pre {
    background-color: #f8f9fa;
    padding: 10px;
    border-radius: 5px;
    border: 1px solid #dee2e6;
    text-align: left;
    white-space: pre-wrap;
    word-wrap: break-word;
}

/* Estilos del pie de página */
footer {
    margin-top: 20px;
    color: #666;
    text-align: center;
    padding: 20px;
    background-color: #f8f9fa;
    position: relative;
    width: 100%;
    border-top: 1px solid #ccc;
}
</style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
<div class="container">
    <h1 id="inicio">Materiales</h1>

    <?php echo $mensaje_error; ?>

    <!-- Formulario de búsqueda de material -->
    <form method="post">
        <div class="form-group">
            <input type="text" class="form-control" name="busqueda" placeholder='Buscar por Título' required>
        </div>
        <button type="submit" class="btn btn-primary btn-block" name="buscar">Buscar Material</button>
    </form>

    <!-- Mostrar datos del material para modificar -->
    <?php if ($material_seleccionado): ?>
        <form method="post" style="margin-top: 20px;">
            <input type="hidden" name="id" value="<?php echo $material_seleccionado['id']; ?>">
            <div class="form-group">
                <label for="titulo">Título</label>
                <input type="text" class="form-control" name="titulo" value="<?php echo $material_seleccionado['titulo']; ?>" required>
            </div>
            <div class="form-group">
                <label for="autor">Autor</label>
                <input type="text" class="form-control" name="autor" value="<?php echo $material_seleccionado['autor']; ?>" required>
            </div>
            <div class="form-group">
                <label for="anio_publicacion">Año de Publicación</label>
                <input type="number" class="form-control" name="anio_publicacion" value="<?php echo $material_seleccionado['anio_publicacion']; ?>" required>
            </div>
            <div class="form-group">
                <label for="categoria">Categoría</label>
                <input type="text" class="form-control" name="categoria" value="<?php echo $material_seleccionado['categoria']; ?>" required>
            </div>
        </form>

        <?php if (!empty($datos_qr)): ?>
            <div id="qrcode-container">
                <h2>Código QR del Material:</h2>
                <div id="qrcode"></div><br>
                <p><strong>Contenido del QR:</strong></p>
                <pre><?php echo nl2br(htmlspecialchars($datos_qr)); ?></pre>
                <button id="downloadBtn">Descargar Código QR (PNG)</button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
    var datos_qr = `<?php echo $datos_qr; ?>`;
    if (datos_qr) {
        var qrcode = new QRCode(document.getElementById("qrcode"), {
            text: datos_qr,
            width: 200,
            height: 200,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    }

    document.getElementById('downloadBtn').addEventListener('click', function() {
        var img = document.querySelector('#qrcode img');
        if(img) {
            var link = document.createElement('a');
            link.href = img.src;
            link.download = "QR_" + <?php echo $material_seleccionado ? $material_seleccionado['id'] : '0'; ?> + ".png";
            link.click();
        }
    });
</script>
<a href="ingreso_bibliotecario.php">Volver a la página principal</a>
<!-- Pie de página -->
<footer>
    <?php include 'footer.html'; ?>
</footer>
</body>
</html>