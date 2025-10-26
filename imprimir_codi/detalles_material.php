<?php
require '../conexion/CONECTOR.PHP';

$material = null;
$fotos = [];

// Verificar si se proporcionó un código
if (isset($_GET['codigo'])) {
    $codigo = $_GET['codigo'];
    
    try {
        // Consulta para obtener todos los datos del material
        $sql = "SELECT m.*, a.nombre as area_nombre 
                FROM materiales m 
                LEFT JOIN areas a ON m.area_id = a.id 
                WHERE m.codigo = :codigo";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':codigo', $codigo);
        $stmt->execute();
        $material = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Obtener fotos si existen
        if ($material && !empty($material['fotos'])) {
            $fotos = json_decode($material['fotos'], true);
        }
        
    } catch (PDOException $e) {
        die("Error al consultar el material: " . $e->getMessage());
    }
}

// Si no se encuentra el material, mostrar error
if (!$material) {
    http_response_code(404);
    $titulo_pagina = "Material No Encontrado";
} else {
    $titulo_pagina = $material['titulo'] . " - Biblioteca";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titulo_pagina); ?></title>
    <link rel="icon" href="../img/icono.ico" type="image/x-icon">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px 0;
            text-align: center;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            color: #2e7d32;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header .codigo {
            color: #666;
            font-size: 1.2em;
            font-weight: 300;
        }
        
        .material-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .fotos-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        h2 {
            color: #2e7d32;
            margin-bottom: 20px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 10px;
            font-size: 1.8em;
        }
        
        .info-grid {
            display: grid;
            gap: 15px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            font-weight: bold;
            color: #555;
            min-width: 150px;
        }
        
        .info-value {
            color: #333;
            text-align: right;
            flex: 1;
        }
        
        .disponibilidad {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: bold;
            font-size: 0.9em;
        }
        
        .disponible {
            background: #d4edda;
            color: #155724;
        }
        
        .no-disponible {
            background: #f8d7da;
            color: #721c24;
        }
        
        .fotos-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        
        .foto-item {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .foto-item:hover {
            transform: scale(1.05);
        }
        
        .foto-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
        }
        
        .no-fotos {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 40px 0;
            grid-column: 1 / -1;
        }
        
        .btn-volver {
            display: inline-block;
            background: #6c757d;
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 20px;
            transition: all 0.3s ease;
            font-weight: bold;
        }
        
        .btn-volver:hover {
            background: #545b62;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        
        .error-container {
            text-align: center;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 60px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .error-container h1 {
            color: #dc3545;
            margin-bottom: 20px;
        }
        
        .qr-info {
            background: rgba(46, 125, 50, 0.1);
            border-left: 4px solid #2e7d32;
            padding: 15px;
            margin-top: 20px;
            border-radius: 0 8px 8px 0;
        }
        
        @media (max-width: 768px) {
            .material-content {
                grid-template-columns: 1fr;
            }
            
            .fotos-grid {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 2em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!$material): ?>
            <!-- Página de error si no se encuentra el material -->
            <div class="error-container">
                <h1>❌ Material No Encontrado</h1>
                <p>El material que buscas no existe o el código QR es inválido.</p>
                <a href="javascript:history.back()" class="btn-volver">← Volver Atrás</a>
            </div>
        <?php else: ?>
            <!-- Encabezado -->
            <div class="header">
                <h1><?php echo htmlspecialchars($material['titulo']); ?></h1>
                <p class="codigo">Código: <?php echo htmlspecialchars($material['codigo']); ?></p>
            </div>
            
            <!-- Contenido principal -->
            <div class="material-content">
                <!-- Información del material -->
                <div class="info-card">
                    <h2>📋 Información del Material</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Título:</span>
                            <span class="info-value"><?php echo htmlspecialchars($material['titulo']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Autor:</span>
                            <span class="info-value"><?php echo htmlspecialchars($material['autor']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Año Publicación:</span>
                            <span class="info-value"><?php echo htmlspecialchars($material['anio_publicacion']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Editorial:</span>
                            <span class="info-value"><?php echo htmlspecialchars($material['editorial']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Categoría:</span>
                            <span class="info-value"><?php echo htmlspecialchars($material['categoria']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Área:</span>
                            <span class="info-value"><?php echo htmlspecialchars($material['area_nombre'] ?? 'No especificada'); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Ubicación Física:</span>
                            <span class="info-value"><?php echo htmlspecialchars($material['clasificacion_fisica'] ?? 'No asignada'); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Estado:</span>
                            <span class="info-value">
                                <span class="disponibilidad <?php echo ($material['disponibilidad'] == 'Disponible') ? 'disponible' : 'no-disponible'; ?>">
                                    <?php echo htmlspecialchars($material['disponibilidad']); ?>
                                </span>
                            </span>
                        </div>
                    </div>
                    
                    <div class="qr-info">
                        <strong>ℹ️ Información del QR</strong>
                        <p style="margin-top: 8px; font-size: 0.9em;">
                            Este código QR fue generado automáticamente y contiene toda la información del material bibliográfico.
                        </p>
                    </div>
                </div>
                
                <!-- Fotos del material -->
                <div class="fotos-card">
                    <h2>📸 Imágenes del Material</h2>
                    <?php if (!empty($fotos)): ?>
                        <div class="fotos-grid">
                            <?php foreach ($fotos as $foto): ?>
                                <div class="foto-item">
                                    <img src="../img_libros/<?php echo htmlspecialchars($foto); ?>" 
                                         alt="Foto de <?php echo htmlspecialchars($material['titulo']); ?>"
                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2Y0ZjZmOCIvPjx0ZXh0IHg9IjEwMCIgeT0iMTAwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IiM2NjYiIHRleHQtYW5jaG9yPSJtaWRkbGUiPkltYWdlbiBubyBlbmNvbnRyYWRhPC90ZXh0Pjwvc3ZnPg=='">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-fotos">
                            <p>No hay imágenes disponibles para este material</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Botón de volver -->
            <div style="text-align: center;">
                <a href="javascript:history.back()" class="btn-volver">← Volver Atrás</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Mejorar la experiencia de usuario
        document.addEventListener('DOMContentLoaded', function() {
            // Agregar efecto de carga suave a las imágenes
            const images = document.querySelectorAll('img');
            images.forEach(img => {
                img.addEventListener('load', function() {
                    this.style.opacity = '1';
                });
                img.style.opacity = '0';
                img.style.transition = 'opacity 0.3s ease';
            });
            
            // Mostrar mensaje de bienvenida si es la primera visita
            if (!sessionStorage.getItem('qrVisited')) {
                console.log('Bienvenido desde código QR');
                sessionStorage.setItem('qrVisited', 'true');
            }
        });
    </script>
</body>
</html>