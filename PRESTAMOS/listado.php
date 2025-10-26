<?php
require '../conexion/CONECTOR.PHP'; // Conexión a la base de datos

$mensaje = "";

// Devolución de material
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['devolver_material'])) {
    $prestamo_id = $_POST['prestamo_id'];

    $sql_materiales = "SELECT material_id, cantidad FROM prestamos WHERE id = ?";
    $stmt_materiales = $conn->prepare($sql_materiales);
    $stmt_materiales->execute([$prestamo_id]);
    $materiales_prestamo = $stmt_materiales->fetchAll(PDO::FETCH_ASSOC);

    $sql_estado = "UPDATE prestamos SET estado = 'devuelto' WHERE id = ?";
    $stmt_estado = $conn->prepare($sql_estado);
    $stmt_estado->execute([$prestamo_id]);

    foreach ($materiales_prestamo as $material) {
        $sql_disponibilidad = "UPDATE materiales SET disponibilidad = disponibilidad + ? WHERE id = ?";
        $stmt_disponibilidad = $conn->prepare($sql_disponibilidad);
        $stmt_disponibilidad->execute([$material['cantidad'], $material['material_id']]);
    }

    $mensaje = '<div class="alert alert-success text-center">Devolución realizada correctamente.</div>';
}

// Extensión de préstamo
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['extender_prestamo'])) {
    $prestamo_id = $_POST['prestamo_id'];
    $dias = isset($_POST['dias_extender']) ? (int)$_POST['dias_extender'] : 0;

    if ($dias > 0) {
        $sql = "UPDATE prestamos SET fecha_devolucion = DATE_ADD(fecha_devolucion, INTERVAL ? DAY) WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$dias, $prestamo_id]);
        $mensaje = '<div class="alert alert-info text-center">La fecha de devolución se extendió ' . $dias . ' días.</div>';
    } else {
        $mensaje = '<div class="alert alert-danger text-center">Ingrese un número válido de días.</div>';
    }
}

// Parámetros de ordenamiento
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'fecha_reciente';
$direccion = isset($_GET['dir']) ? $_GET['dir'] : 'desc';

// Mapeo de órdenes a campos de BD
$ordenamientos = [
    'fecha_reciente' => 'p.fecha_devolucion',
    'fecha_antigua' => 'p.fecha_devolucion',
    'estado' => 'p.estado',
    'socio' => 's.nombre',
    'material' => 'm.titulo'
];

$campo_orden = $ordenamientos[$orden] ?? 'p.fecha_devolucion';
$dir_sql = ($orden == 'fecha_antigua') ? 'ASC' : 'DESC';

// Consulta SQL con ordenamiento
$sql = "SELECT 
           
            s.id AS socio_id,
            s.nombre AS socio, 
            s.apellido, 
            s.email,
            s.telefono,
            p.fecha_prestamo, 
            p.fecha_devolucion, 
            p.estado,
            p.cantidad,
            m.titulo AS material_titulo,
            m.id AS material_id,
            m.autor AS material_autor
        FROM prestamos p
        JOIN socios s ON p.socio_id = s.id
        JOIN materiales m ON p.material_id = m.id
        ORDER BY $campo_orden $dir_sql, p.fecha_devolucion DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Actualizar estado a "atrasado"
foreach ($prestamos as &$p) {
    if ($p['estado'] === 'pendiente') {
        $fecha_dev = new DateTime($p['fecha_devolucion']);
        $ahora = new DateTime();
        if ($ahora > $fecha_dev) {
            $p['estado'] = 'atrasado';
            $sql_update = "UPDATE prestamos SET estado = 'atrasado' WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->execute([$p['prestamo_id']]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Materiales Prestados</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../assets/img/icono.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #e8f5e9; font-family: Arial, sans-serif; padding-bottom: 100px; }
        .container { width: 95%; margin: 30px auto; }
        .card { border-radius: 10px; box-shadow: 0 0 10px #ccc; overflow-x: auto; }
        h1, h2 { color: #2e7d32; }
        .btn-primary { background-color: #2e7d32; border-color: #2e7d32; }
        .btn-primary:hover { background-color: #1b5e20; border-color: #1b5e20; }
        footer {
            background-color: #343a40;
            color: white;
            padding: 20px;
            text-align: center;
            width: 100%;
            position: fixed;
            bottom: 0;
            left: 0;
        }
        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #6c757d;
            text-decoration: none;
            font-size: 1.1rem;
        }
        .search-container {
            margin-bottom: 20px;
        }
        .badge-atrasado {
            background-color: #dc3545;
        }
        .badge-pendiente {
            background-color: #ffc107;
            color: #212529;
        }
        .badge-devuelto {
            background-color: #28a745;
        }
        .actions-column {
            white-space: nowrap;
        }
        .materiales-cell {
            max-width: 250px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .table th {
            white-space: nowrap;
            position: sticky;
            top: 0;
            background-color: #f8f9fa;
        }
        .filter-bar {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }
        .filter-item {
            margin-right: 15px;
            margin-bottom: 10px;
        }
        .filter-btn {
            background: white;
            border: 1px solid #dee2e6;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            color: #495057;
            transition: all 0.3s;
        }
        .filter-btn:hover {
            background: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }
        .filter-btn.active {
            background: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }
        .stats-bar {
            background: #e9ecef;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .stat-item {
            margin-right: 20px;
            font-weight: bold;
        }
        @media (max-width: 768px) {
            .container {
                width: 100%;
                padding: 15px;
            }
            .table td, .table th {
                padding: 0.5rem;
                font-size: 0.9rem;
            }
            .actions-column {
                white-space: normal;
            }
            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.8rem;
            }
            .filter-item {
                margin-right: 5px;
                margin-bottom: 5px;
            }
            .filter-btn {
                padding: 6px 10px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">📚 Listado de Materiales Prestados</h1>
        
        <!-- Barra de estadísticas -->
        <?php
        $total_prestamos = count($prestamos);
        $pendientes = array_filter($prestamos, fn($p) => $p['estado'] === 'pendiente');
        $atrasados = array_filter($prestamos, fn($p) => $p['estado'] === 'atrasado');
        $devueltos = array_filter($prestamos, fn($p) => $p['estado'] === 'devuelto');
        ?>
        <div class="stats-bar">
            <span class="stat-item">Total: <?= $total_prestamos ?></span>
            <span class="stat-item text-warning">Pendientes: <?= count($pendientes) ?></span>
            <span class="stat-item text-danger">Atrasados: <?= count($atrasados) ?></span>
            <span class="stat-item text-success">Devueltos: <?= count($devueltos) ?></span>
        </div>

        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">🎯 Filtros y Ordenamiento</h4>
            </div>

            <div class="card-body">
                <!-- Barra de filtros y ordenamiento -->
                <div class="filter-bar">
                    <div class="d-flex flex-wrap align-items-center">
                        <strong class="filter-item">Ordenar por:</strong>
                        
                        <!-- Orden por fecha -->
                        <div class="filter-item">
                            <a href="?orden=fecha_reciente&dir=desc" class="filter-btn <?= $orden == 'fecha_reciente' ? 'active' : '' ?>">
                                <i class="bi bi-sort-down"></i> Fecha Reciente
                            </a>
                        </div>
                        <div class="filter-item">
                            <a href="?orden=fecha_antigua&dir=asc" class="filter-btn <?= $orden == 'fecha_antigua' ? 'active' : '' ?>">
                                <i class="bi bi-sort-up"></i> Fecha Antigua
                            </a>
                        </div>
                        
                        <!-- Orden por estado -->
                        <div class="filter-item">
                            <a href="?orden=estado&dir=asc" class="filter-btn <?= $orden == 'estado' ? 'active' : '' ?>">
                                <i class="bi bi-filter"></i> Estado
                            </a>
                        </div>
                        
                        <!-- Orden por socio -->
                        <div class="filter-item">
                            <a href="?orden=socio&dir=asc" class="filter-btn <?= $orden == 'socio' ? 'active' : '' ?>">
                                <i class="bi bi-person"></i> Socio
                            </a>
                        </div>
                        
                        <!-- Orden por material -->
                        <div class="filter-item">
                            <a href="?orden=material&dir=asc" class="filter-btn <?= $orden == 'material' ? 'active' : '' ?>">
                                <i class="bi bi-book"></i> Material
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Buscador -->
                <div class="search-container">
                    <div class="input-group mb-3">
                        <input type="text" id="searchInput" class="form-control" placeholder="Buscar por socio, material, autor, estado..." aria-label="Buscar">
                        <button class="btn btn-outline-secondary" type="button" id="button-addon2">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>

                <?= $mensaje; ?>

                <?php if (!empty($prestamos)): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    
                                    <th>SOCIO</th>
                                    <th>MATERIAL</th>
                                    <th>AUTOR</th>
                                    <th>CANTIDAD</th>
                                    <th>F. PRÉSTAMO</th>
                                    <th>F. DEVOLUCIÓN</th>
                                    <th>ESTADO</th>
                                    <th>ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody">
                                <?php foreach ($prestamos as $p): ?>
                                    <tr>
                                        
                                        <td>
                                            <?= htmlspecialchars($p['socio'] . ' ' . $p['apellido']) ?><br>
                                            <small class="text-muted"><?= htmlspecialchars($p['email']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($p['material_titulo']) ?></td>
                                        <td><?= htmlspecialchars($p['material_autor']) ?></td>
                                        <td class="text-center"><?= $p['cantidad'] ?></td>
                                        <td><?= date('d/m/Y', strtotime($p['fecha_prestamo'])) ?></td>
                                        <td><?= date('d/m/Y', strtotime($p['fecha_devolucion'])) ?></td>
                                        <td>
                                            <?php if ($p['estado'] === 'devuelto'): ?>
                                                <span class="badge bg-success">Devuelto</span>
                                            <?php elseif ($p['estado'] === 'atrasado'): ?>
                                                <span class="badge bg-danger">Atrasado</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pendiente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="actions-column">
                                            <?php if ($p['estado'] !== 'devuelto'): ?>
                                                <!-- Devolver -->
                                                <form method="POST" class="mb-2">
                                                    <input type="hidden" name="prestamo_id" value="<?= $p['prestamo_id'] ?>">
                                                    <button class="btn btn-danger btn-sm w-100 mb-1" name="devolver_material" title="Devolver material">
                                                        <i class="bi bi-arrow-return-left"></i> Devolver
                                                    </button>
                                                </form>

                                                <!-- Extender -->
                                                <form method="POST" class="mb-2">
                                                    <input type="hidden" name="prestamo_id" value="<?= $p['prestamo_id'] ?>">
                                                    <div class="input-group input-group-sm">
                                                        <input type="number" name="dias_extender" value="7" min="1" class="form-control" style="width: 60px;" title="Días a extender">
                                                        <button class="btn btn-warning btn-sm" name="extender_prestamo" title="Extender préstamo">
                                                            <i class="bi bi-calendar-plus"></i>
                                                        </button>
                                                    </div>
                                                </form>

                                                <!-- Recordatorio WhatsApp -->
                                                <?php
                                                $telefono = preg_replace('/[^0-9]/', '', $p['telefono']);
                                                $mensajeWhatsapp = rawurlencode("Hola {$p['socio']}, te recordamos que debés devolver el material:\n\n{$p['material_titulo']}\nAutor: {$p['material_autor']}\nFecha límite: " . date('d/m/Y', strtotime($p['fecha_devolucion'])) . "\n\nGracias.");
                                                $linkWhatsapp = "https://wa.me/{$telefono}?text={$mensajeWhatsapp}";
                                                ?>
                                                <a href="<?= $linkWhatsapp ?>" target="_blank" class="btn btn-success btn-sm w-100" title="Enviar recordatorio por WhatsApp">
                                                    <i class="bi bi-whatsapp"></i> Recordar
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">Devuelto</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">No hay registros de materiales prestados.</div>
                <?php endif; ?>
            </div>
        </div>

        <a href="../ingreso_bibliotecario_1.php" class="mt-3">
            <i class="bi bi-arrow-left"></i> Volver a la página principal
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Búsqueda en la tabla
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll('#tableBody tr');
            
            rows.forEach(function(row) {
                let textContent = row.textContent.toLowerCase();
                row.style.display = textContent.includes(filter) ? '' : 'none';
            });
        });
    </script>
</body>
</html>