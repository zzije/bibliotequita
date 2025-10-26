<?php
session_start();

try {
    $conn = new PDO("mysql:host=localhost;dbname=biblioteca", 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $correo = strtolower($_POST['email']);
    $telefono = $_POST['telefono']; // Nuevo campo
    $usuario = $_POST['usuario'];
    $password = $_POST['password'];
    $clave_unica = $_POST['clave_unica'];

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $hashedClaveUnica = password_hash($clave_unica, PASSWORD_DEFAULT);

    try {
        // Verificar si el correo ya está registrado
        $sql = "SELECT * FROM bibliotecarios WHERE email = :email";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':email', $correo);
        $stmt->execute();

        if ($stmt->fetch()) {
            echo "<div style='color: #fff; background-color: #e74c3c; padding: 10px; border-radius: 5px; text-align:center;'>
                    Usuario existente, por favor <a href='login.html' style='color: #fff; text-decoration:underline;'>loguearse</a>
                  </div>";
        } else {
            // Insertar nuevo bibliotecario con teléfono
            $sql = "INSERT INTO bibliotecarios (nombre, email, telefono, usuario, password, Clave_unica) 
                    VALUES (:nombre, :email, :telefono, :usuario, :password, :clave_unica)";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $correo);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':usuario', $usuario);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':clave_unica', $hashedClaveUnica);

            if ($stmt->execute()) {
                echo "<div style='color: #fff; background-color: #2ecc71; padding: 10px; border-radius: 5px; text-align:center;'>
                        Registro exitoso. Ya puedes <a href='login.html' style='color: #fff; text-decoration:underline;'>iniciar sesión</a>
                      </div>";
            } else {
                echo "<div style='color: #fff; background-color: #e74c3c; padding: 10px; border-radius: 5px; text-align:center;'>
                        Error en el registro. Inténtalo de nuevo.
                      </div>";
            }
        }
    } catch (PDOException $e) {
        echo "<div style='color: #fff; background-color: #e74c3c; padding: 10px; border-radius: 5px; text-align:center;'>
                Error de base de datos: " . $e->getMessage() . "
              </div>";
    }
}

$conn = null;
?>
