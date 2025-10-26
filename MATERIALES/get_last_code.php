<?php
require '../conexion/CONECTOR.PHP'; // Asegúrate que esta ruta es correcta

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['area_id'])) {
    $area_id = (int)$_POST['area_id'];

    try {
        // Contar cuántos materiales hay en esa área
        $stmt_count = $conn->prepare("SELECT COUNT(*) as total FROM materiales WHERE area_id = :area_id");
        $stmt_count->bindParam(':area_id', $area_id, PDO::PARAM_INT);
        $stmt_count->execute();
        $totalMateriales = (int)$stmt_count->fetchColumn();

        // Obtener el último número usado (por si se han eliminado algunos y queremos seguir el último consecutivo)
        $stmt_last = $conn->prepare("SELECT codigo FROM materiales WHERE area_id = :area_id ORDER BY id DESC LIMIT 1");
        $stmt_last->bindParam(':area_id', $area_id, PDO::PARAM_INT);
        $stmt_last->execute();
        $lastMaterial = $stmt_last->fetch(PDO::FETCH_ASSOC);

        if ($lastMaterial && preg_match('/-(\d+)$/', $lastMaterial['codigo'], $matches)) {
            $lastNumber = (int)$matches[1];
        } else {
            $lastNumber = 0;
        }

        echo json_encode([
            'success' => true,
            'total' => $totalMateriales,
            'last_number' => $lastNumber
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error de base de datos: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Solicitud no válida.'
    ]);
}
