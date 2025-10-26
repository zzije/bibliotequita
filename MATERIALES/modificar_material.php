<?php
require '../conexion/conectatew.php'; // Conexión PDO centralizada

$mensaje_exito = '';
$material_seleccionado = null;
$materiales_encontrados = [];
$areas = [];
$fotos_actuales = [];

// Obtener todas las áreas con sus abreviaturas
try {
    $sql_areas = "SELECT id, nombre, abreviado FROM areas ORDER BY nombre";
    $stmt_areas = $pdo->query($sql_areas);
    $areas = $stmt_areas->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al consultar áreas: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['buscar'])) {
        // Búsqueda de materiales
        $busqueda = trim($_POST['busqueda']);
        $sql = "SELECT m.*, a.abreviado 
                FROM materiales m
                JOIN areas a ON m.area_id = a.id
                WHERE m.titulo LIKE :busqueda 
                ORDER BY m.titulo, m.autor";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':busqueda' => "%$busqueda%"]);
        $materiales_encontrados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($materiales_encontrados)) {
            $mensaje = "No se encontraron materiales.";
        }
    } elseif (isset($_POST['seleccionar'])) {
        // Selección de material para modificar
        $id = $_POST['id_material'];
        $sql = "SELECT m.*, a.abreviado 
                FROM materiales m
                JOIN areas a ON m.area_id = a.id
                WHERE m.id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $material_seleccionado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Cargar fotos actuales si existen
        if ($material_seleccionado && !empty($material_seleccionado['fotos'])) {
            $fotos_actuales = json_decode($material_seleccionado['fotos'], true);
        }
        
    }  elseif (isset($_POST['modificar'])) {
    // Datos del formulario - CORREGIDO LOS NOMBRES DE VARIABLES
    $id = $_POST['id'];
    $titulo = trim($_POST['titulo']);
    $autor = trim($_POST['autor']);
    $anio_publicacion = trim($_POST['anio_publicacion']); // Con tilde
    $disponibilidad = trim($_POST['disponibilidad']); // Exactamente como en el formulario
    $area_id = $_POST['area_id'];
    $categoria = trim($_POST['categoria']);
    $editorial = trim($_POST['editorial']);
    $pasillo = $_POST['pasillo'];
    $estante = $_POST['estante'];
    $nivel = $_POST['nivel'];
    
    // Obtener abreviatura del área
    $abreviatura = '';
    foreach ($areas as $area) {
        if ($area['id'] == $area_id) {
            $abreviatura = $area['Abreviado'];
            break;
        }
    }
    
    $codigo_ubicacion = "$abreviatura-$pasillo-$estante-$nivel";

    try {
        $pdo->beginTransaction();
        
        // Procesar nuevas fotos si se subieron
        $nuevas_fotos = [];
        if (isset($_FILES['nuevas_fotos']) && !empty($_FILES['nuevas_fotos']['name'][0])) {
            $nuevas_fotos = procesarFotos($_FILES['nuevas_fotos'], $material_seleccionado['codigo']);
            if (isset($nuevas_fotos['error'])) {
                throw new Exception($nuevas_fotos['error']);
            }
        }
        
        // Combinar fotos existentes con nuevas (eliminar las marcadas para eliminar)
        $fotos_finales = [];
        
        // Obtener fotos actuales
        if (!empty($material_seleccionado['fotos'])) {
            $fotos_actuales = json_decode($material_seleccionado['fotos'], true);
        } else {
            $fotos_actuales = [];
        }
        
        // Mantener fotos existentes que no fueron marcadas para eliminar
        if (isset($_POST['fotos_a_mantener'])) {
            foreach ($_POST['fotos_a_mantener'] as $foto_mantener) {
                if (in_array($foto_mantener, $fotos_actuales)) {
                    $fotos_finales[] = $foto_mantener;
                }
            }
        }
        
        // Agregar nuevas fotos
        $fotos_finales = array_merge($fotos_finales, $nuevas_fotos);
        
        // Limitar a 4 fotos máximo
        $fotos_finales = array_slice($fotos_finales, 0, 4);
        
        // 1. Actualizar datos básicos del material - VARIABLES CORREGIDAS
        $sql_material = "UPDATE materiales 
                        SET titulo = :titulo,
                            autor = :autor,
                            anio_publicacion = :anio_publicacion,
                            disponibilidad = :disponibilidad,
                            area_id = :area_id,
                            categoria = :categoria,
                            editorial = :editorial,
                            fotos = :fotos
                        WHERE id = :id";
        
        $fotos_json = !empty($fotos_finales) ? json_encode($fotos_finales) : null;
        
        $stmt_material = $pdo->prepare($sql_material);
        $stmt_material->execute([
            ':titulo' => $titulo,
            ':autor' => $autor,
            ':anio_publicacion' => $anio_publicacion, // Con tilde
            ':disponibilidad' => $disponibilidad, // Exacto
            ':area_id' => $area_id,
            ':categoria' => $categoria,
            ':editorial' => $editorial,
            ':fotos' => $fotos_json,
            ':id' => $id
        ]);
        
        // 2. Actualizar o insertar ubicación física
        // Primero verificamos si ya existe una ubicación para este material
        $sql_check = "SELECT id FROM ubicaciones_fisicas WHERE material_id = :material_id";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([':material_id' => $id]);
        $existe_ubicacion = $stmt_check->fetch();
        
        if ($existe_ubicacion) {
            // Actualizar ubicación existente
            $sql_ubicacion = "UPDATE ubicaciones_fisicas 
                             SET pasillo = :pasillo,
                                 estante = :estante,
                                 nivel = :nivel,
                                 codigo_ubicacion = :codigo_ubicacion,
                                 fecha_asignacion = CURRENT_DATE
                             WHERE material_id = :material_id";
        } else {
            // Insertar nueva ubicación
            $sql_ubicacion = "INSERT INTO ubicaciones_fisicas 
                            (material_id, pasillo, estante, nivel, codigo_ubicacion)
                            VALUES (:material_id, :pasillo, :estante, :nivel, :codigo_ubicacion)";
        }
        
        $stmt_ubicacion = $pdo->prepare($sql_ubicacion);
        $stmt_ubicacion->execute([
            ':material_id' => $id,
            ':pasillo' => $pasillo,
            ':estante' => $estante,
            ':nivel' => $nivel,
            ':codigo_ubicacion' => $codigo_ubicacion
        ]);
        
        $pdo->commit();
        $mensaje_exito = "Material y ubicación actualizados correctamente." . 
                        (!empty($nuevas_fotos) ? " Se agregaron " . count($nuevas_fotos) . " nueva(s) foto(s)." : "");
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = "Error al actualizar: " . $e->getMessage();
    }
}
}

// Función para procesar fotos
function procesarFotos($archivos_fotos, $codigo_material) {
    $fotos_procesadas = [];
    $directorio = '../img_libros/';
    
    // Crear directorio si no existe
    if (!is_dir($directorio)) {
        if (!mkdir($directorio, 0777, true)) {
            return ['error' => 'No se pudo crear el directorio de imágenes.'];
        }
    }
    
    // Validar y procesar cada archivo
    for ($i = 0; $i < count($archivos_fotos['name']); $i++) {
        if ($archivos_fotos['error'][$i] === UPLOAD_ERR_OK) {
            // Validar tipo de archivo
            $tipo_permitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $tipo_archivo = mime_content_type($archivos_fotos['tmp_name'][$i]);
            
            if (!in_array($tipo_archivo, $tipo_permitidos)) {
                return ['error' => 'Tipo de archivo no permitido. Solo JPG, PNG, GIF y WebP.'];
            }
            
            // Validar tamaño (máximo 5MB)
            if ($archivos_fotos['size'][$i] > 5 * 1024 * 1024) {
                return ['error' => 'La imagen es demasiado grande. Máximo 5MB.'];
            }
            
            // Generar nombre único
            $extension = pathinfo($archivos_fotos['name'][$i], PATHINFO_EXTENSION);
            $nombre_archivo = $codigo_material . '_' . uniqid() . '.' . $extension;
            $ruta_completa = $directorio . $nombre_archivo;
            
            // Mover archivo
            if (move_uploaded_file($archivos_fotos['tmp_name'][$i], $ruta_completa)) {
                $fotos_procesadas[] = $nombre_archivo;
            } else {
                return ['error' => 'Error al subir la imagen.'];
            }
            
            // Limitar a 4 fotos
            if (count($fotos_procesadas) >= 4) {
                break;
            }
        }
    }
    
    return $fotos_procesadas;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="img/icono.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Material</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { background-color: #e8f5e9; font-family: Arial, sans-serif; }
        .container { margin-top: 50px; max-width: 900px; }
        h1 { color: #2e7d32; text-align: center; margin-bottom: 30px; }
        .btn-primary { background-color: #2e7d32; border-color: #2e7d32; }
        .btn-primary:hover { background-color: #1b5e20; border-color: #1b5e20; }
        .alert-success { background-color: #c8e6c9; color: #2e7d32; border-color: #2e7d32; }
        .form-group label { color: #1b5e20; font-weight: 500; }
        .material-card { border-left: 4px solid #2e7d32; margin-bottom: 15px; }
        .location-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
        #clasificacion-fisica { background-color: #f8f9fa; font-weight: bold; }
        footer { background-color: #161245; color: white; padding: 20px; margin-top: 40px; }
        a.volver { color: #6c757d; text-decoration: none; }
        a.volver:hover { color: #218838; }
        
        /* Estilos para fotos */
        .fotos-container { margin: 20px 0; }
        .fotos-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin: 15px 0; }
        .foto-item { position: relative; border: 2px solid #ddd; border-radius: 8px; padding: 10px; text-align: center; }
        .foto-item img { max-width: 100%; max-height: 150px; object-fit: cover; }
        .foto-checkbox { position: absolute; top: 5px; left: 5px; }
        .btn-remove-foto { position: absolute; top: 5px; right: 5px; background: red; color: white; border: none; border-radius: 50%; width: 25px; height: 25px; cursor: pointer; }
        .file-input-container { position: relative; overflow: hidden; display: inline-block; }
        .file-input-container input[type=file] { position: absolute; left: 0; top: 0; opacity: 0; }
        .fotos-preview { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 10px; }
        .foto-preview-item { position: relative; border: 2px dashed #ccc; border-radius: 8px; padding: 10px; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Modificar Material</h1>

        <!-- Formulario de Búsqueda -->
        <form method="post" class="mb-4">
            <div class="form-group">
                <label for="busqueda">Buscar por Título</label>
                <input type="text" class="form-control" name="busqueda" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block" name="buscar">Buscar Material</button>
        </form>

        <!-- Resultados de Búsqueda -->
        <?php if (!empty($materiales_encontrados)): ?>
            <div class="resultados-busqueda mb-4">
                <h3>Resultados de la búsqueda</h3>
                <p class="text-muted">Se encontraron <?= count($materiales_encontrados) ?> materiales.</p>
                
                <form method="post">
                    <?php foreach ($materiales_encontrados as $material): ?>
                        <div class="card material-card mb-2">
                            <div class="card-body">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="id_material" 
                                           id="material_<?= $material['id'] ?>" 
                                           value="<?= $material['id'] ?>" required>
                                    <label class="form-check-label" for="material_<?= $material['id'] ?>">
                                        <h5><?= htmlspecialchars($material['titulo']) ?></h5>
                                        <p class="mb-1"><strong>Autor:</strong> <?= htmlspecialchars($material['autor']) ?></p>
                                        <p class="mb-1"><strong>Ubicación:</strong> <?= htmlspecialchars($material['clasificacion_fisica'] ?? 'No asignada') ?></p>
                                    </label>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-primary btn-block mt-3" name="seleccionar">Seleccionar este material</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Formulario de Modificación -->
        <?php if ($material_seleccionado): ?>
            <form method="post" enctype="multipart/form-data" class="mt-4">
                <input type="hidden" name="id" value="<?= $material_seleccionado['id'] ?>">
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="titulo">Título</label>
                        <input type="text" class="form-control" name="titulo" value="<?= htmlspecialchars($material_seleccionado['titulo']) ?>" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="autor">Autor</label>
                        <input type="text" class="form-control" name="autor" value="<?= htmlspecialchars($material_seleccionado['autor']) ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="anio_publicacion">Año</label>
                        <input type="number" class="form-control" name="anio_publicacion" min="1000" max="<?= date('Y') ?>" value="<?= htmlspecialchars($material_seleccionado['anio_publicacion']) ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="disponibilidad">Disponibilidad</label>
                        <input type="text" class="form-control" name="disponibilidad" value="<?= htmlspecialchars($material_seleccionado['disponibilidad']) ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="area_id">Área</label>
                        <select class="form-control" name="area_id" required>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?= $area['id'] ?>" 
                                    <?= $area['id'] == $material_seleccionado['area_id'] ? 'selected' : '' ?>
                                    data-abreviado="<?= $area['abreviado'] ?>">
                                    <?= htmlspecialchars($area['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="categoria">Categoría</label>
                        <input type="text" class="form-control" name="categoria" value="<?= htmlspecialchars($material_seleccionado['categoria']) ?>" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="editorial">Editorial</label>
                        <input type="text" class="form-control" name="editorial" value="<?= htmlspecialchars($material_seleccionado['editorial']) ?>" required>
                    </div>
                </div>

                <!-- Sección de Fotos -->
                <div class="card mt-3 mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Fotos del Material (Máximo 4)</h5>
                    </div>
                    <div class="card-body">
                        <!-- Fotos Actuales -->
                        <?php if (!empty($fotos_actuales)): ?>
                            <div class="form-group">
                                <label>Fotos Actuales (Selecciona las que quieres mantener)</label>
                                <div class="fotos-grid">
                                    <?php foreach ($fotos_actuales as $index => $foto): ?>
                                        <div class="foto-item">
                                            <input type="checkbox" class="foto-checkbox" 
                                                   name="fotos_a_mantener[]" 
                                                   value="<?= htmlspecialchars($foto) ?>" 
                                                   id="foto_<?= $index ?>" checked>
                                            <label for="foto_<?= $index ?>">
                                                <img src="../img_libros/<?= htmlspecialchars($foto) ?>" 
                                                     alt="Foto del material" 
                                                     onerror="this.style.display='none'">
                                                <div style="font-size: 12px; margin-top: 5px;">
                                                    <?= htmlspecialchars($foto) ?>
                                                </div>
                                            </label>
                                            <button type="button" class="btn-remove-foto" 
                                                    onclick="document.getElementById('foto_<?= $index ?>').checked = false; this.parentElement.style.opacity='0.5';">
                                                ×
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No hay fotos actualmente para este material.</p>
                        <?php endif; ?>

                        <!-- Agregar Nuevas Fotos -->
                        <div class="form-group">
                            <label for="nuevas_fotos">Agregar Nuevas Fotos</label>
                            <div class="file-input-container">
                                <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('nuevas_fotos').click()">
                                    📷 Seleccionar Nuevas Fotos
                                </button>
                                <input type="file" id="nuevas_fotos" name="nuevas_fotos[]" multiple accept="image/*" style="display: none;" 
                                       onchange="previewNuevasFotos(this)">
                            </div>
                            <small class="form-text text-muted">
                                Formatos permitidos: JPG, PNG, GIF, WebP. Máximo 5MB por imagen.
                                Total máximo: 4 fotos (actuales + nuevas).
                            </small>
                            
                            <div class="fotos-preview" id="nuevas-fotos-preview"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Sección de Ubicación Física -->
                <div class="card mt-3 mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Ubicación Física</h5>
                    </div>
                    <div class="card-body">
                        <div class="location-grid">
                            <div class="form-group">
                                <label for="pasillo">Pasillo (A-J)</label>
                                <select class="form-control" name="pasillo" required>
                                    <option value="">Seleccione pasillo</option>
                                    <?php foreach (range('A', 'J') as $letra): ?>
                                        <option value="<?= $letra ?>" <?= ($material_seleccionado['pasillo'] ?? '') == $letra ? 'selected' : '' ?>>
                                            <?= $letra ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="estante">Estante (1-30)</label>
                                <select class="form-control" name="estante" required>
                                    <option value="">Seleccione estante</option>
                                    <?php foreach (range(1, 30) as $numero): ?>
                                        <option value="<?= $numero ?>" <?= ($material_seleccionado['estante'] ?? '') == $numero ? 'selected' : '' ?>>
                                            <?= $numero ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="nivel">Nivel (1-4)</label>
                                <select class="form-control" name="nivel" required>
                                    <option value="">Seleccione nivel</option>
                                    <?php foreach (range(1, 4) as $nivel): ?>
                                        <option value="<?= $nivel ?>" <?= ($material_seleccionado['nivel'] ?? '') == $nivel ? 'selected' : '' ?>>
                                            <?= $nivel ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group mt-3">
                            <label for="clasificacion-fisica">Código de Ubicación</label>
                            <input type="text" class="form-control" id="clasificacion-fisica" 
                                   value="<?= $material_seleccionado['clasificacion_fisica'] ?? '' ?>" readonly>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block" name="modificar">Guardar Cambios</button>
            </form>
        <?php endif; ?>

        <!-- Mensajes de Retroalimentación -->
        <?php if ($mensaje_exito): ?>
            <div class="alert alert-success text-center mt-4">
                <?= $mensaje_exito ?>
            </div>
        <?php elseif (isset($mensaje)): ?>
            <div class="alert alert-warning text-center mt-4">
                <?= $mensaje ?>
            </div>
        <?php endif; ?>
        
        <a href="ingreso_bibliotecario.php" class="volver d-block text-center mt-4">← Volver al menú principal</a>
    </div>

    <footer class="text-center">
        <p>Practica Profesionalizante I<br>
        Sistema de Gestión Bibliotecaria</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script>
    $(document).ready(function() {
        // Generar código de ubicación automáticamente
        function actualizarCodigoUbicacion() {
            const areaAbrev = $('select[name="area_id"] option:selected').data('abreviado');
            const pasillo = $('select[name="pasillo"]').val();
            const estante = $('select[name="estante"]').val();
            const nivel = $('select[name="nivel"]').val();
            
            if (areaAbrev && pasillo && estante && nivel) {
                const codigo = `${areaAbrev}-${pasillo}-${estante}-${nivel}`;
                $('#clasificacion-fisica').val(codigo);
            }
        }
        
        // Escuchar cambios en los selects
        $('select[name="area_id"], select[name="pasillo"], select[name="estante"], select[name="nivel"]').change(function() {
            actualizarCodigoUbicacion();
        });
        
        // Inicializar código al cargar el formulario
        if ($('#clasificacion-fisica').val() === '') {
            actualizarCodigoUbicacion();
        }
    });

    // Función para previsualizar nuevas fotos
    function previewNuevasFotos(input) {
        const preview = document.getElementById('nuevas-fotos-preview');
        preview.innerHTML = '';
        
        if (input.files && input.files.length > 0) {
            // Calcular espacio disponible para nuevas fotos
            const fotosActuales = document.querySelectorAll('input[name="fotos_a_mantener[]"]:checked').length;
            const espacioDisponible = 4 - fotosActuales;
            const files = Array.from(input.files).slice(0, espacioDisponible);
            
            if (files.length < input.files.length) {
                alert(`Solo puedes agregar ${espacioDisponible} foto(s) nueva(s) para mantener el máximo de 4.`);
            }
            
            files.forEach((file, index) => {
                if (file.type.match('image.*')) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'foto-preview-item';
                        div.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" class="btn-remove-foto" onclick="removeNuevaFoto(${index})">×</button>
                            <div style="font-size: 12px; margin-top: 5px;">${file.name}</div>
                        `;
                        preview.appendChild(div);
                    };
                    
                    reader.readAsDataURL(file);
                }
            });
            
            // Actualizar el input files para mantener solo las permitidas
            const dt = new DataTransfer();
            files.forEach(file => dt.items.add(file));
            input.files = dt.files;
        }
    }

    // Función para eliminar nueva foto de la previsualización
    function removeNuevaFoto(index) {
        const input = document.getElementById('nuevas_fotos');
        const files = Array.from(input.files);
        files.splice(index, 1);
        
        const dt = new DataTransfer();
        files.forEach(file => dt.items.add(file));
        input.files = dt.files;
        
        // Volver a generar previsualización
        previewNuevasFotos(input);
    }
    </script>
</body>
</html>