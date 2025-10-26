<?php
require '../conexion/CONECTOR.PHP';

$material_seleccionado = null;
$codigo_barra = '';
$mensaje_error = '';
$info_qr = '';

// Manejar búsqueda del material
if (isset($_POST['buscar'])) {
    $busqueda = trim($_POST['busqueda']);

    if (!empty($busqueda)) {
        // Consulta basada en la estructura de la imagen
        $sql = "SELECT * FROM materiales WHERE titulo LIKE :busqueda OR autor LIKE :busqueda";
        $stmt = $conn->prepare($sql);
        $param = '%' . $busqueda . '%';
        $stmt->bindParam(':busqueda', $param, PDO::PARAM_STR);

        try {
            $stmt->execute();
            $material_seleccionado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($material_seleccionado) {
                // Usar 'codigo' como código de barras (según la imagen)
                $codigo_barra = $material_seleccionado['codigo'];
                
                // URL para la página de detalles - CORREGIDO
                $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
                $url_detalles = $base_url . dirname($_SERVER['PHP_SELF']) . "/detalles_material.php?codigo=" . urlencode($material_seleccionado['codigo']);
                $info_qr = $url_detalles;
            } else {
                $mensaje_error = "<p style='color:red;'>No se encontró material con ese título o autor.</p>";
            }
        } catch (PDOException $e) {
            $mensaje_error = "<p style='color:red;'>Error en la búsqueda: " . $e->getMessage() . "</p>";
        }
    } else {
        $mensaje_error = "<p style='color:red;'>Ingrese un título o autor para buscar.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="img/icono.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generar Códigos - Biblioteca</title>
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

        .container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            max-width: 800px;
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

        input[type="text"] {
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 100%;
            font-size: 16px;
        }

        input[type="submit"], .btn-download, .btn-primary {
            background-color: #28a745;
            color: white;
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            font-weight: bold;
            transition: background-color 0.3s ease, transform 0.2s ease;
            margin: 5px;
        }

        input[type="submit"]:hover, .btn-download:hover, .btn-primary:hover {
            background-color: #218838;
            transform: scale(1.05);
        }

        .btn-secondary {
            background-color: #007bff;
        }

        .btn-secondary:hover {
            background-color: #0056b3;
        }

        .codes-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 30px;
        }

        .code-section {
            background-color: #e9f5ff;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #b0bec5;
            min-width: 300px;
            flex: 1;
        }

        .material-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: left;
        }

        .material-info h3 {
            color: #2e7d32;
            margin-top: 0;
        }

        #qrcode {
            margin: 10px auto;
            display: inline-block;
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #qrcode img {
            border: 2px solid #ddd;
            border-radius: 8px;
            max-width: 200px;
            max-height: 200px;
        }

        .qr-loading {
            color: #666;
            font-style: italic;
        }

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

        .error-message {
            color: red;
            padding: 10px;
            margin: 10px 0;
        }

        .info-disponibilidad {
            font-weight: bold;
            padding: 5px;
            border-radius: 4px;
            margin-top: 10px;
        }

        .disponible {
            background-color: #d4edda;
            color: #155724;
        }

        .no-disponible {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <link rel="icon" href="../assets/img/icono.ico" type="image/x-icon">
</head>
<body>
<div class="container">
    <h1 id="inicio">Generar Códigos</h1>

    <!-- Mostrar mensajes de error -->
    <?php if (!empty($mensaje_error)): ?>
        <div class="error-message"><?php echo $mensaje_error; ?></div>
    <?php endif; ?>

    <!-- Formulario de búsqueda de material -->
    <form method="post">
        <div class="form-group">
            <input type="text" class="form-control" name="busqueda" placeholder='Buscar por Título o Autor' required 
                   value="<?php echo isset($_POST['busqueda']) ? htmlspecialchars($_POST['busqueda']) : ''; ?>">
        </div>
        <button type="submit" class="btn btn-primary btn-block" name="buscar">Buscar Material</button>
    </form>

    <!-- Mostrar datos del material y códigos -->
    <?php if ($material_seleccionado): ?>
        <div class="material-info">
            <h3>Información del Material</h3>
            <p><strong>Título:</strong> <?php echo htmlspecialchars($material_seleccionado['titulo']); ?></p>
            <p><strong>Autor:</strong> <?php echo htmlspecialchars($material_seleccionado['autor']); ?></p>
            <p><strong>Año Publicación:</strong> <?php echo htmlspecialchars($material_seleccionado['anio_publicacion']); ?></p>
            <p><strong>Editorial:</strong> <?php echo htmlspecialchars($material_seleccionado['editorial']); ?></p>
            <p><strong>Categoría:</strong> <?php echo htmlspecialchars($material_seleccionado['categoria']); ?></p>
            <p><strong>Clasificación Física:</strong> <?php echo htmlspecialchars($material_seleccionado['clasificacion_fisica']); ?></p>
            <p><strong>Código:</strong> <?php echo htmlspecialchars($material_seleccionado['codigo']); ?></p>
            
            <!-- Mostrar disponibilidad con estilo -->
            <div class="info-disponibilidad <?php echo ($material_seleccionado['disponibilidad'] == 'Disponible') ? 'disponible' : 'no-disponible'; ?>">
                <strong>Disponibilidad:</strong> <?php echo htmlspecialchars($material_seleccionado['disponibilidad']); ?>
            </div>
        </div>

        <div class="codes-container">
            <!-- Sección de Código de Barras -->
            <div class="code-section">
                <h2>Código de Barras</h2>
                <p><strong>Código:</strong> <?php echo $codigo_barra; ?></p>
                <svg id="barcode"></svg><br>
                <button class="btn-download" onclick="downloadBarcode()">Descargar Código de Barras (SVG)</button>
            </div>

            <!-- Sección de Código QR -->
            <div class="code-section">
                <h2>Código QR</h2>
                <p>Escanea para ver detalles completos</p>
                <?php if ($material_seleccionado && !empty($codigo_barra)): ?>
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?php echo urlencode($info_qr); ?>" 
                         alt="Código QR" 
                         style="border: 2px solid #ddd; border-radius: 8px;">
                    <br><br>
                    <button class="btn-download btn-secondary" onclick="downloadQRCodeSimple()">Descargar QR (PNG)</button>
                    <p class="text-muted" style="margin-top: 10px; font-size: 12px;">
                        Este QR dirige a: <?php echo htmlspecialchars($url_detalles); ?>
                    </p>
                <?php else: ?>
                    <div class="qr-loading">No hay información para generar QR</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    // Generar código de barras
    var codigo_barra = '<?php echo $codigo_barra; ?>';
    if (codigo_barra) {
        JsBarcode("#barcode", codigo_barra, {
            format: "CODE128",
            displayValue: true,
            fontSize: 16,
            width: 2,
            height: 80,
            margin: 10
        });
    }

    // Función para descargar código de barras
    function downloadBarcode() {
        if (!codigo_barra) {
            alert('No hay código de barras para descargar.');
            return;
        }
        
        var svg = document.getElementById('barcode');
        var svgData = new XMLSerializer().serializeToString(svg);
        var svgBlob = new Blob([svgData], {type: 'image/svg+xml;charset=utf-8'});
        var svgUrl = URL.createObjectURL(svgBlob);
        var downloadLink = document.createElement('a');
        downloadLink.href = svgUrl;
        downloadLink.download = 'barcode_' + codigo_barra + ".svg";
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }

    // Función para descargar código QR
    function downloadQRCodeSimple() {
        var qrImage = document.querySelector('.code-section img');
        if (qrImage) {
            var downloadLink = document.createElement('a');
            downloadLink.href = qrImage.src;
            downloadLink.download = 'qrcode_<?php echo $codigo_barra; ?>.png';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
    }
</script>

<a href="../ingreso_bibliotecario_1.php">Volver a la página principal</a>

<!-- Pie de página -->

</body>
</html>