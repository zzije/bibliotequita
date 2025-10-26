<?php
session_start();
require 'conexion/conexion_BD.php';

// Redirigir al login si no hay sesión activa
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Usuario actual
$usuario_actual = $_SESSION['usuario'];

// Obtener datos del bibliotecario, incluyendo la imagen
try {
    $sql = "SELECT nombre, email, usuario, telefono, picture FROM bibliotecarios WHERE usuario = :usuario";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':usuario', $usuario_actual);
    $stmt->execute();
    $datos_usuario = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Si hay error, continuar con valores por defecto
    $datos_usuario = [];
}

// Si no hay imagen cargada, usar la por defecto
$imagen_perfil = !empty($datos_usuario['picture']) 
    ? 'uploads/' . htmlspecialchars($datos_usuario['picture']) 
    : 'assets/img/login.png';

// Nombre para mostrar (usar nombre real si está disponible)
$nombre_display = !empty($datos_usuario['nombre']) 
    ? htmlspecialchars($datos_usuario['nombre']) 
    : htmlspecialchars($_SESSION['usuario']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <link rel="icon" href="assets/img/icono.ico" type="image/x-icon">
  <title>e-LibeR - I.E.S. - ESCUELA NORMAL SUPERIOR "GENERAL MANUEL BELGRANO"</title>
  <?php include 'componentes/encabezado.html'; ?>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body, html {
      height: 100%;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .jumbotron {
      background: linear-gradient(to bottom, rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.8)),
                  url('assets/img/biblioadmin.webp');
      background-size: cover;
      background-position: center;
      color: white;
      height: 300px;
      margin-bottom: 0;
      position: relative;
    }

    .jumbotron::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.4);
    }

    .jumbotron .container {
      position: relative;
      z-index: 2;
    }

    .navbar-nav {
      margin-left: auto;
      margin-right: auto;
      text-align: center;
    }

    .navbar .navbar-collapse {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .navbar {
      position: relative;
      z-index: 10;
      margin-bottom: 0;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .content {
      flex: 1;
      position: relative;
      display: flex;
      justify-content: center;
      align-items: center;
      padding-top: 0;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .content img {
      max-width: 100%;
      height: auto;
      flex-grow: 1;
      opacity: 0.9;
    }

    .calendar-wrapper {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background-color: rgba(255, 255, 255, 0.95);
      padding: 25px;
      border-radius: 15px;
      z-index: 1;
      box-shadow: 0 8px 32px rgba(0,0,0,0.2);
      backdrop-filter: blur(10px);
    }

    iframe {
      border: 0;
      width: 650px;
      height: 450px;
      border-radius: 10px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    footer {
      background: linear-gradient(135deg, #052442 0%, #0d3b66 100%);
      color: white;
      padding: 20px;
      text-align: center;
      margin-top: 0;
      border-top: 3px solid #28a745;
    }

    hr {
      border: 0;
      height: 20px;
      background-color: white;
      width: 2px;
      margin: 12px 0;
    }

    .disabled-link {
      pointer-events: none;
      color: grey;
    }

    /* Estilo para imagen de perfil circular */
    .perfil-img {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #28a745;
        margin-left: 10px;
        margin-right: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .perfil-img:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }

    /* Mejoras para el menú de usuario */
    .user-container {
        display: flex;
        align-items: center;
        background: rgba(255,255,255,0.1);
        padding: 5px 15px;
        border-radius: 30px;
        margin-right: 10px;
    }

    .user-info {
        display: flex;
        flex-direction: column;
        margin-right: 10px;
    }

    .user-name {
        color: white;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .user-role {
        color: #28a745;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .dropdown-menu {
        border: none;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        border-radius: 10px;
        overflow: hidden;
    }

    .dropdown-item {
        padding: 10px 15px;
        transition: all 0.3s ease;
        border-left: 3px solid transparent;
    }

    .dropdown-item:hover {
        background-color: #052442;
        color: white;
        border-left: 3px solid #28a745;
        transform: translateX(5px);
    }

    .dropdown-item i {
        margin-right: 8px;
        width: 20px;
        text-align: center;
    }

    .nav-link {
        font-weight: 500;
        transition: all 0.3s ease;
        padding: 10px 15px !important;
        border-radius: 5px;
        margin: 0 2px;
    }

    .nav-link:hover {
        background-color: rgba(255,255,255,0.1);
        transform: translateY(-2px);
    }

    .dropdown-toggle::after {
        margin-left: 5px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .calendar-wrapper {
            position: relative;
            transform: none;
            top: auto;
            left: auto;
            margin: 20px;
            width: 90%;
        }
        
        iframe {
            width: 100%;
            height: 300px;
        }
        
        .user-container {
            flex-direction: column;
            text-align: center;
        }
        
        .user-info {
            margin-right: 0;
            margin-bottom: 5px;
        }
    }
  </style>
</head>
<body>

<div class="jumbotron text-center" style="margin-bottom:0">
  <div class="container">
    <img src="assets/img/logo.png" alt="Bibliotecario" width="400" height="120" style="filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.5));">
    <h4 style="margin-top: 20px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"><u>ADMINISTRACIÓN DE BIBLIOTECA</u></h4>
  </div>
</div>

<nav class="navbar navbar-expand-sm bg-dark navbar-dark">
  <div class="collapse navbar-collapse" id="collapsibleNavbar">
    <!-- Contenedor de información de usuario -->
    <div class="user-container">
      <img src="<?php echo $imagen_perfil; ?>" alt="Perfil de <?php echo $nombre_display; ?>" class="perfil-img">
      <div class="user-info">
        <span class="user-name"><?php echo $nombre_display; ?></span>
        <span class="user-role">Bibliotecario</span>
      </div>
      <!-- Menú desplegable del usuario -->
    <div class="user-menu">
      <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="color:white;">
        <i class="bi bi-gear-fill"></i> 
      </a>
      <div class="dropdown-menu" aria-labelledby="navbarDropdown">
        <a class="dropdown-item" href="CONTRASEÑA_USU.php">
          <i class="bi bi-key-fill"></i> Cambiar contraseña
        </a>
        <a class="dropdown-item" href="MODIF_USU.php">
          <i class="bi bi-person-lines-fill"></i> Modificar datos
        </a>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="logout.php" style="color: #dc3545 !important;">
          <i class="bi bi-box-arrow-right"></i> Cerrar sesión
        </a>
      </div>
    </div>
    </div>
    
    
    
    <ul class="navbar-nav">
      <!-- Socios -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
          <i class="bi bi-people-fill"></i> Socios
        </a>
        <div class="dropdown-menu">
          <a class="dropdown-item" href="SOCIOS/agregar_socio.php">
            <i class="bi bi-person-plus"></i> Nuevo Socio
          </a>
          <a class="dropdown-item" href="socios/modificar_socio.php">
            <i class="bi bi-pencil-square"></i> Buscar/Modificar
          </a>
          <a class="dropdown-item" href="socios/baja_socio.php">
            <i class="bi bi-trash"></i> Dar de Baja
          </a>
        </div>
      </li>
      <hr>
      
      <!-- Materiales -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
          <i class="bi bi-journals"></i> Materiales
        </a>
        <div class="dropdown-menu">
          <a class="dropdown-item" href="materiales/agregar_material.php">
            <i class="bi bi-journal-plus"></i> Nuevo Material
          </a>
          <a class="dropdown-item" href="materiales/unificado.php">
            <i class="bi bi-search"></i> Buscar/Modificar
          </a>
          <a class="dropdown-item" href="materiales/eliminar_material.php">
            <i class="bi bi-trash"></i> Eliminar
          </a>
        </div>
      </li>
      <hr>
      
      <!-- Áreas -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
          <i class="bi bi-diagram-3"></i> Áreas
        </a>
        <div class="dropdown-menu">
          <a class="dropdown-item" href="areas/cargar_area.php">
            <i class="bi bi-plus-square"></i> Nueva Área
          </a>
          <a class="dropdown-item" href="areas/modificar_area.php">
            <i class="bi bi-pencil-square"></i> Modificar
          </a>
          <a class="dropdown-item" href="areas/eliminar_area.php">
            <i class="bi bi-trash"></i> Eliminar
          </a>
        </div>
      </li>
      <hr>
      
      <!-- Avisador -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
          <i class="bi bi-megaphone-fill"></i> Avisador
        </a>
        <div class="dropdown-menu">
          <a class="dropdown-item" href="avisador/subir_noticia.php">
            <i class="bi bi-plus-square"></i> Nueva Noticia
          </a>
          <a class="dropdown-item" href="avisador/avisador.php">
            <i class="bi bi-pencil-square"></i> Modificar/Eliminar
          </a>
        </div>
      </li>
      <hr>
      
      <!-- Préstamos -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
          <i class="bi bi-arrow-left-right"></i> Préstamos
        </a>
        <div class="dropdown-menu">
          <a class="dropdown-item" href="prestamos/prestamo.php">
            <i class="bi bi-plus-square"></i> Nuevo Préstamo
          </a>
          <a class="dropdown-item" href="prestamos/Devolvamos_juntos.php">
            <i class="bi bi-arrow-return-left"></i> Listado/Devolución
          </a>
        </div>
      </li>
      <hr>
      
      <!-- Imprimir Código -->
      <li class="nav-item">
        <a class="nav-link" href="imprimir_codi/carga_material.php">
          <i class="bi bi-printer-fill"></i> Imprimir Código
        </a>
      </li>
      <hr>
      
      <!-- Notas -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" style="color:#28a745" href="#" data-toggle="dropdown">
          <i class="bi bi-sticky-fill"></i> Notas
        </a>
        <div class="dropdown-menu">
          <a class="dropdown-item" href="notas/crear_nota.php">
            <i class="bi bi-file-earmark-plus"></i> Crear Nota
          </a>
          <a class="dropdown-item" href="notas/consultar_nota.php">
            <i class="bi bi-list-ul"></i> Consultar Notas
          </a>
        </div>
      </li>
    </ul>
  </div>
</nav>

<div class="content">
  <img src="assets/img/imagen13.jpg" alt="Imagen de fondo de biblioteca">
  <div class="calendar-wrapper">
    <iframe src="https://calendar.google.com/calendar/embed?src=your_calendar_id&ctz=America%2FNew_York" frameborder="0" scrolling="no"></iframe>
  </div>
</div>

<?php require 'componentes/ALERTA_PRESTAMO.PHP'; ?>

<footer>
  <?php include 'componentes/footer.html'; ?>
</footer>

</body>
</html>