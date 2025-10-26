<?php
require '../conexion/conecta2.php'; // Archivo de conexión a la base de datos

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'])) {
    $id = $_POST['id'];

    try {
        // Preparar y ejecutar la consulta SQL para eliminar la anotación
        $sql = "DELETE FROM anotaciones WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            // Redirigir a la página de anotaciones con mensaje de éxito
            header("Location: consultar_nota.php?mensaje=eliminado");
            exit();
        } else {
            echo "Error al eliminar la anotación.";
        }
    } catch (PDOException $e) {
        echo "Error en la base de datos: " . $e->getMessage();
    }
}
?>
