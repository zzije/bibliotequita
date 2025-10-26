<?php 
require '../conexion/CONECTOR.PHP';

$areas = [];
$error = '';
$mensaje = '';
$tipoMensaje = ''; // success o danger

// Cargar áreas
try {
    $sql_areas = "SELECT * FROM areas ORDER BY nombre";
    $stmt_areas = $conn->query($sql_areas);
    $areas = $stmt_areas->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al consultar áreas: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $area_id = (int)($_POST['tipo'] ?? 0);
    $codigo = trim($_POST['codigo'] ?? '');
    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $anio_publicacion = trim($_POST['anio_publicacion'] ?? '');
    $disponibilidad = trim($_POST['disponibilidad'] ?? '');
    $editorial = trim($_POST['editorial'] ?? '');
    $clasificacion_fisica = trim($_POST['clasificacion_fisica_hidden'] ?? '');
    $fotos_subidas = [];

    // Validaciones básicas
    if (empty($codigo) || empty($titulo) || empty($autor) || empty($anio_publicacion) || 
        empty($disponibilidad) || empty($editorial) || $area_id <= 0 || empty($clasificacion_fisica)) {
        $mensaje = "❌ Todos los campos son obligatorios.";
        $tipoMensaje = "danger";
    } elseif (!preg_match('/^\d{4}$/', $anio_publicacion) || $anio_publicacion < 1000 || $anio_publicacion > date('Y')) {
        $mensaje = "❌ El año debe tener 4 dígitos válidos.";
        $tipoMensaje = "danger";
    } else {
        // Procesar fotos si se subieron
        if (isset($_FILES['fotos']) && !empty($_FILES['fotos']['name'][0])) {
            $fotos_subidas = procesarFotos($_FILES['fotos'], $codigo);
            if (isset($fotos_subidas['error'])) {
                $mensaje = "❌ Error en fotos: " . $fotos_subidas['error'];
                $tipoMensaje = "danger";
            }
        }

        // Si no hay errores con las fotos, proceder con la inserción
        if (empty($mensaje)) {
            try {
                $sql = "INSERT INTO materiales 
                        (codigo, titulo, autor, anio_publicacion, disponibilidad, editorial, area_id, clasificacion_fisica, fotos) 
                        VALUES (:codigo, :titulo, :autor, :anio_publicacion, :disponibilidad, :editorial, :area_id, :clasificacion_fisica, :fotos)";

                $stmt = $conn->prepare($sql);
                $stmt->bindParam(':codigo', $codigo);
                $stmt->bindParam(':titulo', $titulo);
                $stmt->bindParam(':autor', $autor);
                $stmt->bindParam(':anio_publicacion', $anio_publicacion);
                $stmt->bindParam(':disponibilidad', $disponibilidad);
                $stmt->bindParam(':editorial', $editorial);
                $stmt->bindParam(':area_id', $area_id);
                $stmt->bindParam(':clasificacion_fisica', $clasificacion_fisica);
                
                // Guardar nombres de fotos como JSON
                $fotos_json = !empty($fotos_subidas) ? json_encode($fotos_subidas) : null;
                $stmt->bindParam(':fotos', $fotos_json);

                if ($stmt->execute()) {
                    $mensaje = "✅ Material registrado exitosamente." . 
                              (!empty($fotos_subidas) ? " Se subieron " . count($fotos_subidas) . " foto(s)." : "");
                    $tipoMensaje = "success";
                    // Limpiar campos
                    $codigo = $titulo = $autor = $anio_publicacion = $disponibilidad = $editorial = $clasificacion_fisica = '';
                } else {
                    $mensaje = "❌ Error al guardar el material.";
                    $tipoMensaje = "danger";
                }
            } catch (PDOException $e) {
                $mensaje = "❌ Error de inserción: " . $e->getMessage();
                $tipoMensaje = "danger";
            }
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
    <title>Agregar Material</title>
    <link rel="icon" href="../assets/img/icono.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { background-color: #e8f5e9; font-family: Arial; }
        .container { margin-top: 50px; }
        h1 { color: #2e7d32; text-align: center; margin-bottom: 30px; }
        label { color: #1b5e20; }
        #codigo-container { display: none; }
        .location-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
        #clasificacion-fisica { background-color: #e9e9e9; font-weight: bold; padding: 10px; margin-top: 10px; }
        .fotos-preview { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 10px; }
        .foto-preview-item { position: relative; border: 2px dashed #ccc; border-radius: 8px; padding: 10px; text-align: center; }
        .foto-preview-item img { max-width: 100%; max-height: 150px; object-fit: cover; }
        .btn-remove-foto { position: absolute; top: 5px; right: 5px; background: red; color: white; border: none; border-radius: 50%; width: 25px; height: 25px; cursor: pointer; }
        .file-input-container { position: relative; overflow: hidden; display: inline-block; }
        .file-input-container input[type=file] { position: absolute; left: 0; top: 0; opacity: 0; }
    </style>
</head>
<body>
<div class="container">
    <h1>Agregar Nuevo Material</h1>

    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?= $tipoMensaje ?> text-center"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="tipo">Área</label>
            <select class="form-control" name="tipo" id="tipo" required>
                <option value="">Seleccione un Área</option>
                <?php foreach ($areas as $area): ?>
                    <option value="<?= $area['id'] ?>" data-abreviado="<?= $area['Abreviado'] ?>" data-codigo="<?= $area['codigo_dewey'] ?>">
                        <?= htmlspecialchars($area['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" id="codigo-container">
            <label for="codigo">Código</label>
            <input type="text" class="form-control" name="codigo" id="codigo" readonly required>
            <small class="form-text text-muted">El código se genera automáticamente</small>
        </div>

        <div class="form-group">
            <label for="titulo">Título</label>
            <input type="text" class="form-control" name="titulo" value="<?= htmlspecialchars($titulo ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="autor">Autor</label>
            <input type="text" class="form-control" name="autor" value="<?= htmlspecialchars($autor ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="anio_publicacion">Año</label>
            <input type="number" class="form-control" name="anio_publicacion" min="1000" max="9999" value="<?= htmlspecialchars($anio_publicacion ?? '') ?>" required>
        </div>
        
        <div class="form-group"><label for="disponibilidad">Disponibilidad</label><input type="text" class="form-control" name="disponibilidad" value="<?= htmlspecialchars($disponibilidad ?? '') ?>" required></div>
        
        <div class="form-group">
            <label for="editorial">Editorial</label>
            <input type="text" class="form-control" name="editorial" value="<?= htmlspecialchars($editorial ?? '') ?>" required>
        </div>

        <!-- Sección de Fotos -->
        <div class="form-group">
            <label for="fotos">Fotos del Material (Máximo 4)</label>
            <div class="file-input-container">
                <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('fotos').click()">
                    📷 Seleccionar Fotos
                </button>
                <input type="file" id="fotos" name="fotos[]" multiple accept="image/*" style="display: none;" 
                       onchange="previewFotos(this)">
            </div>
            <small class="form-text text-muted">Formatos permitidos: JPG, PNG, GIF, WebP. Máximo 5MB por imagen.</small>
            
            <div class="fotos-preview" id="fotos-preview"></div>
        </div>

        <!-- Clasificación Física -->
        <div class="form-group">
            <label>Ubicación Física</label>
            <div class="location-grid">
                <div class="form-group">
                    <label for="pasillo">Pasillo (A-Z)</label>
                    <select class="form-control" id="pasillo" name="pasillo" required></select>
                </div>
                <div class="form-group">
                    <label for="tipo_almacenamiento">Tipo</label>
                    <select class="form-control" id="tipo_almacenamiento" name="tipo_almacenamiento" required>
                        <option value="">Seleccione tipo</option>
                        <option value="E">Estante (E)</option>
                        <option value="M">Mueble (M)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="estante">Número (1-30)</label>
                    <select class="form-control" id="estante" name="estante" required></select>
                </div>
                <div class="form-group">
                    <label for="nivel">Nivel (1-6)</label>
                    <select class="form-control" id="nivel" name="nivel" required>
                        <option value="">Seleccione nivel</option>
                        <?php for($i=1;$i<=6;$i++): ?>
                            <option value="<?= $i ?>"><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <input type="text" class="form-control" id="clasificacion-fisica" readonly>
            <input type="hidden" id="clasificacion-fisica-hidden" name="clasificacion_fisica_hidden">
        </div>

        <button type="submit" class="btn btn-success btn-block">Guardar Material</button>
    </form>

    <a href="../ingreso_bibliotecario_1.php" class="d-block text-center mt-4">← Volver</a>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script>
$(document).ready(function () {
    const pasillosPorArea = {
        <?php foreach ($areas as $area): ?>
            '<?= $area['id'] ?>': <?= json_encode(explode(',', $area['pasillos_disponibles'] ?? 'A,B,C,D,E,F,G,H,I,J')) ?>,
        <?php endforeach; ?>
    };
    const estantesPorArea = {
        <?php foreach ($areas as $area): ?>
            '<?= $area['id'] ?>': Array.from({length: <?= $area['max_estantes'] ?? 30 ?>}, (_, i) => i + 1),
        <?php endforeach; ?>
    };

    function actualizarUbicacionFisica() {
        const areaId = $('#tipo').val();
        const abreviatura = $('#tipo option:selected').data('abreviado');
        $('#pasillo').empty().append('<option value="">Seleccione pasillo</option>');
        if(areaId && pasillosPorArea[areaId]) pasillosPorArea[areaId].forEach(l => $('#pasillo').append(`<option value="${l}">${l}</option>`));
        $('#estante').empty().append('<option value="">Seleccione estante</option>');
        if(areaId && estantesPorArea[areaId]) estantesPorArea[areaId].forEach(n => $('#estante').append(`<option value="${n}">${n}</option>`));
        actualizarClasificacionFisica();
    }

    function actualizarClasificacionFisica() {
        const areaCode = $('#tipo option:selected').data('abreviado');
        const pasillo = $('#pasillo').val();
        const tipoAlmacenamiento = $('#tipo_almacenamiento').val();
        const estante = $('#estante').val();
        const nivel = $('#nivel').val();
        if(areaCode && pasillo && tipoAlmacenamiento && estante && nivel){
            const clasificacion = `${areaCode}-${pasillo}-(${tipoAlmacenamiento})${estante}-${nivel}`;
            $('#clasificacion-fisica').val(clasificacion);
            $('#clasificacion-fisica-hidden').val(clasificacion);
        } else {
            $('#clasificacion-fisica').val('');
            $('#clasificacion-fisica-hidden').val('');
        }
    }

    $('#tipo').change(function(){
        const selected = $(this).find(':selected');
        const areaId = selected.val();
        const baseCode = selected.data('codigo');
        if(areaId){
            $('#codigo-container').show();
            $.ajax({
                url:'get_last_code.php',
                type:'POST',
                data:{area_id:areaId},
                dataType:'json',
                success:function(res){
                    let nextNumber = (res.success ? parseInt(res.last_number)+1 : 1);
                    let newCode = baseCode+'-'+String(nextNumber).padStart(3,'0');
                    $('#codigo').val(newCode);
                },
                error:function(){ $('#codigo').val(baseCode+'-001'); }
            });
            actualizarUbicacionFisica();
        } else {
            $('#codigo-container').hide();
            $('#codigo').val('');
            $('#clasificacion-fisica').val('');
        }
    });

    $('#pasillo, #tipo_almacenamiento, #estante, #nivel').change(actualizarClasificacionFisica);
});

// Función para previsualizar fotos
function previewFotos(input) {
    const preview = document.getElementById('fotos-preview');
    preview.innerHTML = '';
    
    if (input.files && input.files.length > 0) {
        // Limitar a 4 fotos
        const files = Array.from(input.files).slice(0, 4);
        
        files.forEach((file, index) => {
            if (file.type.match('image.*')) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'foto-preview-item';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <button type="button" class="btn-remove-foto" onclick="removeFoto(${index})">×</button>
                        <div style="font-size: 12px; margin-top: 5px;">${file.name}</div>
                    `;
                    preview.appendChild(div);
                };
                
                reader.readAsDataURL(file);
            }
        });
        
        // Actualizar el input files para mantener solo las 4 primeras
        const dt = new DataTransfer();
        files.forEach(file => dt.items.add(file));
        input.files = dt.files;
    }
}

// Función para eliminar foto de la previsualización
function removeFoto(index) {
    const input = document.getElementById('fotos');
    const files = Array.from(input.files);
    files.splice(index, 1);
    
    const dt = new DataTransfer();
    files.forEach(file => dt.items.add(file));
    input.files = dt.files;
    
    // Volver a generar previsualización
    previewFotos(input);
}
</script>
</body>
</html>