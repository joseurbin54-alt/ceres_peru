<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 🔐 1. ACCIÓN: DESTRUIR SESIÓN (LOGOUT) DIRECTO
// Si el usuario da clic en "Cerrar sesión" en usuarios.php, limpiamos el navegador por completo
if (isset($_GET['logout']) && $_GET['logout'] === 'true') {
    session_unset();
    session_destroy();
    header("Location: login.php"); // Recargamos limpio sin parámetros en la URL
    exit();
}

include_once("bd.php");
$mensaje = ""; $tipo_mensaje = "error";
$accion = isset($_GET['accion']) ? $_GET['accion'] : 'login';

// 🎛️ 2. CAPTURA DE ERRORES DE INTRUSOS POR URL
if (isset($_GET['error'])) {
    $tipo_mensaje = "error"; // Le damos estilo de alerta/advertencia
    if ($_GET['error'] === 'no_sesion') {
        $mensaje = "⚠️ Debes iniciar sesión con tus credenciales para acceder al sistema.";
    } elseif ($_GET['error'] === 'acceso_denegado') {
        $mensaje = "🚫 Área restringida: No tienes permisos de Administrador.";
    }
}

if ($_POST) {
    $bd = new bd("localhost", "root", "");
    
    if (isset($_POST['form_accion']) && $_POST['form_accion'] === 'recuperar') {
        $email = $_POST['email'];
        $token = bin2hex(random_bytes(20));
        if ($bd->registrar_token_recuperacion($email, $token)) {
            $enlace = "http://" . $_SERVER['HTTP_HOST'] . "/restablecer.php?token=" . $token;
            @mail($email, "Recuperar Contraseña", "Usa este enlace: " . $enlace, "From: no-reply@ceresperu.pe");
            $mensaje = "Se ha enviado un enlace de recuperación a tu correo.";
            $tipo_mensaje = "exito";
        } else {
            $mensaje = "El correo electrónico no está registrado o está inactivo.";
            $tipo_mensaje = "error";
        }
    } else {
        $email = $_POST['email']; $password = $_POST['password'];
        $usuario = $bd->validar_usuario($email, $password);
        if ($usuario) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nom'] = $usuario['nombre'] . ' ' . $usuario['apellido'];
            $_SESSION['usuario_rol'] = $usuario['rol'];
            header("Location: usuarios.php"); exit;
        } else { 
            $mensaje = "Correo o contraseña incorrectos."; 
            $tipo_mensaje = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Ceres Perú – Sistema</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="estilos.css">
  <style>
    /* Estilo rápido para asegurar que los cuadros de error/intrusos se vean impecables */
    .mensaje-box.error {
        background: #ffebee !important;
        color: #c62828 !important;
        border-left: 4px solid #c62828;
        padding: 12px;
        border-radius: 4px;
        font-size: 14px;
        margin-bottom: 20px;
    }
    .mensaje-box.exito {
        background: #e8f5e9 !important;
        color: #2e7d32 !important;
        border-left: 4px solid #2e7d32;
        padding: 12px;
        border-radius: 4px;
        font-size: 14px;
        margin-bottom: 20px;
    }
  </style>
</head>
<body>
<table class="contenedor-principal" cellpadding="0" cellspacing="0">
  <tr>
    <td class="panel-izquierdo">
      <img src="images/Ceres_logo.png" alt="Logo Ceres Perú" class="logo-empresa">
      <span class="logo-nombre">Ceres Perú</span>
      <span class="logo-sub">Fertilizantes Agrícolas</span>
      <span class="logo-badge">Sistema de Gestión Web</span>
    </td>
    <td class="panel-derecho">
      <?php if ($mensaje != ""): ?>
        <div class="mensaje-box <?php echo $tipo_mensaje; ?>"><?php echo $mensaje; ?></div>
      <?php endif; ?>

      <?php if ($accion === 'login'): ?>
        <p class="form-titulo">Bienvenido</p>
        <p class="form-subtitulo">Ingresa tus credenciales para continuar</p>
        <form method="POST" action="">
          <label class="form-label" for="email">Correo electrónico</label>
          <input class="form-input" type="email" id="email" name="email" placeholder="usuario@ceresperu.pe" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
          
          <label class="form-label" for="password">Contraseña</label>
          <input class="form-input" type="password" id="password" name="password" placeholder="••••••••" required>
          
          <a href="?accion=recuperar" class="link-recuperar">¿Olvidaste tu contraseña?</a>
          <input class="btn-ingresar" type="submit" value="Iniciar Sesión →">
        </form>
      <?php elseif ($accion === 'recuperar'): ?>
        <p class="form-titulo">Recuperar Clave</p>
        <p class="form-subtitulo">Escribe tu correo para enviarte un enlace de acceso</p>
        <form method="POST" action="">
          <input type="hidden" name="form_accion" value="recuperar">
          <label class="form-label" for="email">Correo electrónico registrado</label>
          <input class="form-input" type="email" id="email" name="email" placeholder="usuario@ceresperu.pe" required>
          
          <input class="btn-ingresar" type="submit" value="Enviar Enlace">
          <a href="?accion=login" class="link-recuperar" style="text-align:center; margin-top:15px; display:block;">Volver al Login</a>
        </form>
      <?php endif; ?>
      <p class="form-footer">Ceres Perú S.A.C. &nbsp;·&nbsp; Piura, Perú &nbsp;·&nbsp; 2026</p>
    </td>
  </tr>
</table>
</body>
</html>