<?php
session_start();
include_once("bd.php");

// 🚨 CONTROL DE INTRUSOS DIRECTO: Si no hay sesión iniciada, lo bota al login inmediatamente
if (!isset($_SESSION['usuario_id'])) { 
    header("Location: login.php?error=no_sesion"); 
    exit(); 
}

// CONTROL DE ACCESO SEGÚN EL ROL DEL INFORME
if ($_SESSION['usuario_rol'] !== 'administrador') {
    // Si ya inició sesión pero no es administrador, lo mandamos fuera por seguridad
    header("Location: login.php?error=acceso_denegado"); 
    exit();
}

$bd = new bd("localhost", "root", "");
$mensaje = ""; $tipo = "";
$accion = isset($_GET['accion']) ? $_GET['accion'] : 'listar';
$id_edit = isset($_GET['id']) ? intval($_GET['id']) : 0;
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['accion_form'] === 'crear') {
        $email = trim($_POST['email']);
        
        if ($bd->existe_correo($email)) {
            $mensaje = "El correo electrónico '$email' ya se encuentra registrado.";
            $tipo = "error"; $accion = 'nuevo';
        } else {
            $ok = $bd->crear_usuario($_POST['nombre'], $_POST['apellido'], $email, $_POST['password'], $_POST['rol']);
            $mensaje = $ok ? "Usuario creado correctamente." : "Error al crear el usuario.";
            $tipo = $ok ? "exito" : "error"; $accion = 'listar';
        }
    }
    if ($_POST['accion_form'] === 'actualizar') {
        $id_actualizar = intval($_POST['id']);
        $email = trim($_POST['email']);
        
        $usuario_actual = $bd->obtener_usuario($id_actualizar);
        if ($usuario_actual && $usuario_actual['email'] !== $email && $bd->existe_correo($email)) {
            $mensaje = "El correo '$email' ya pertenece a otro colaborador.";
            $tipo = "error"; $accion = 'editar'; $id_edit = $id_actualizar;
        } else {
            $ok = $bd->actualizar_usuario($id_actualizar, $_POST['nombre'], $_POST['apellido'], $email, $_POST['rol'], isset($_POST['activo']) ? 1 : 0);
            $mensaje = $ok ? "Usuario actualizado correctamente." : "Error al actualizar.";
            $tipo = $ok ? "exito" : "error"; $accion = 'listar';
        }
    }
}

// CONTROL DE SEGURIDAD: EL ADMIN NO PUEDE ELIMINARSE A SÍ MISMO
if ($accion === 'eliminar' && $id_edit > 0) {
    if ($id_edit === intval($_SESSION['usuario_id'])) {
        $mensaje = "Acción denegada: No puedes eliminar ni dar de baja tu propia cuenta de administrador.";
        $tipo = "error"; 
        $accion = 'listar';
    } else {
        $ok = $bd->eliminar_usuario($id_edit);
        $mensaje = $ok ? "Usuario eliminado correctamente." : "Error al eliminar.";
        $tipo = $ok ? "exito" : "error"; 
        $accion = 'listar';
    }
}

$usuario_edit = ($accion === 'editar' && $id_edit > 0) ? $bd->obtener_usuario($id_edit) : null;
$lista = ($accion === 'listar') ? $bd->listar_usuarios($buscar) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Usuarios – Ceres Perú</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="estilos.css">
</head>
<body class="panel-body">
<table class="topbar" cellpadding="0" cellspacing="0">
  <tr>
    <td class="topbar-marca">
      <img src="images/Ceres_logo.png" alt="Logo" class="topbar-logo">
      <span class="topbar-titulo">Ceres Perú</span>
      <span class="topbar-sub">Sistema de Gestión Web</span>
    </td>
    <td class="topbar-usuario">
      <span class="topbar-nombre"><?php echo htmlspecialchars($_SESSION['usuario_nom']); ?></span>
      <span class="topbar-rol"><?php echo htmlspecialchars($_SESSION['usuario_rol']); ?></span><br>
      <a  href= "login.php?logout=true" class="btn-salir">⎋ Cerrar sesión</a>
    </td>
  </tr>
</table>

<table class="navbar" cellpadding="0" cellspacing="0">
  <tr>
    <td class="navbar-td">
      <a href="#" class="nav-link">📊 Dashboard</a><a href="#" class="nav-link">🛒 Pedidos</a><a href="#" class="nav-link">📦 Inventario</a><a href="#" class="nav-link">👥 Clientes</a><a href="usuarios.php" class="nav-link activo">🔑 Usuarios</a><a href="#" class="nav-link">📈 Reportes</a>
    </td>
  </tr>
</table>

<table class="contenido" cellpadding="0" cellspacing="0">
  <tr>
    <td>
      <?php if ($mensaje != ""): ?>
        <p class="alerta <?php echo $tipo; ?>"><?php echo $tipo === 'exito' ? '✅' : '⚠️'; ?> <?php echo htmlspecialchars($mensaje); ?></p>
      <?php endif; ?>

      <?php if ($accion === 'listar'): ?>
      <table class="tabla-card" cellpadding="0" cellspacing="0">
        <tr>
          <td class="card-header">
            <table width="100%" cellpadding="0" cellspacing="0">
              <tr>
                <td><span class="card-titulo">👥 Lista de Usuarios</span></td>
                <td align="right">
                  <form method="GET" action="" style="display:inline;">
                    <input type="text" name="buscar" class="buscar-input" placeholder="🔍 Buscar usuario..." value="<?php echo htmlspecialchars($buscar); ?>">
                    <input type="submit" class="btn btn-secondary" value="Buscar">
                    <?php if ($buscar != ""): ?><a href="usuarios.php" class="btn btn-secondary">✖ Limpiar</a><?php endif; ?>
                  </form>
                  <a href="?accion=nuevo" class="btn btn-primary">＋ Nuevo Usuario</a>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td>
            <table class="tabla-datos" cellpadding="0" cellspacing="0">
              <thead>
                <tr><th>#</th><th>Nombre</th><th>Apellido</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr>
              </thead>
              <tbody>
                <?php if (empty($lista)): ?>
                <tr><td colspan="7" class="sin-resultados">🔍 No se encontraron usuarios.</td></tr>
                <?php else: ?>
                <?php foreach ($lista as $u): ?>
                <tr>
                  <td><?php echo $u['id']; ?></td>
                  <td><b><?php echo htmlspecialchars($u['nombre']); ?></b></td>
                  <td><?php echo htmlspecialchars($u['apellido']); ?></td>
                  <td><?php echo htmlspecialchars($u['email']); ?></td>
                  <td><span class="badge badge-<?php echo $u['rol']; ?>"><?php echo ucfirst($u['rol']); ?></span></td>
                  <td><span class="badge <?php echo $u['activo'] ? 'badge-activo' : 'badge-inactivo'; ?>"><?php echo $u['activo'] ? '● Activo' : '○ Inactivo'; ?></span></td>
                  <td>
                    <a href="?accion=editar&id=<?php echo $u['id']; ?>" class="btn btn-warning">✏️ Editar</a>
                    
                    <?php if (intval($u['id']) === intval($_SESSION['usuario_id'])): ?>
                      <span class="btn btn-danger" style="opacity: 0.4; cursor: not-allowed;" title="No puedes eliminarte a ti mismo"> X Eliminar</span>
                    <?php else: ?>
                      <a href="?accion=eliminar&id=<?php echo $u['id']; ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar al usuario <?php echo htmlspecialchars($u['nombre']); ?>?')"> X Eliminar</a>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?><?php endif; ?>
              </tbody>
            </table>
          </td>
        </tr>
      </table>

      <?php elseif ($accion === 'nuevo'): ?>
      <table class="form-card" cellpadding="0" cellspacing="0">
        <tr><td class="form-header">➕ &nbsp; Nuevo Usuario</td></tr>
        <tr>
          <td class="form-body">
            <form method="POST" action="">
              <input type="hidden" name="accion_form" value="crear">
              <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td width="50%" style="padding-right:12px;"><label class="campo-label">Nombre</label><input type="text" name="nombre" class="campo-input" required></td>
                  <td width="50%"><label class="campo-label">Apellido</label><input type="text" name="apellido" class="campo-input" required></td>
                </tr>
                <tr><td colspan="2"><label class="campo-label">Correo Electrónico</label><input type="email" name="email" class="campo-input" required></td></tr>
                <tr>
                  <td style="padding-right:12px;"><label class="campo-label">Contraseña</label><input type="password" name="password" class="campo-input" required></td>
                  <td>
                    <label class="campo-label">Rol</label>
                    <select name="rol" class="campo-input" required>
                      <option value="">-- Seleccionar --</option>
                      <option value="administrador">Administrador</option>
                      <option value="vendedor">Vendedor</option>
                      <option value="almacen">Almacén</option>
                    </select>
                  </td>
                </tr>
                <tr><td colspan="2" align="right" style="padding-top:8px;"><a href="usuarios.php" class="btn btn-secondary">Cancelar</a> <input type="submit" class="btn btn-primary" value="💾 Guardar Usuario"></td></tr>
              </table>
            </form>
          </td>
        </tr>
      </table>

      <?php elseif ($accion === 'editar' && $usuario_edit): ?>
      <table class="form-card" cellpadding="0" cellspacing="0">
        <tr><td class="form-header">✏️ &nbsp; Editar Usuario: <span style="color:#2d6a4f;"><?php echo htmlspecialchars($usuario_edit['nombre'] . ' ' . $usuario_edit['apellido']); ?></span></td></tr>
        <tr>
          <td class="form-body">
            <form method="POST" action="">
              <input type="hidden" name="accion_form" value="actualizar"><input type="hidden" name="id" value="<?php echo $usuario_edit['id']; ?>">
              <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td width="50%" style="padding-right:12px;"><label class="campo-label">Nombre</label><input type="text" name="nombre" class="campo-input" value="<?php echo htmlspecialchars($usuario_edit['nombre']); ?>" required></td>
                  <td width="50%"><label class="campo-label">Apellido</label><input type="text" name="apellido" class="campo-input" value="<?php echo htmlspecialchars($usuario_edit['apellido']); ?>" required></td>
                </tr>
                <tr><td colspan="2"><label class="campo-label">Correo Electrónico</label><input type="email" name="email" class="campo-input" value="<?php echo htmlspecialchars($usuario_edit['email']); ?>" required></td></tr>
                <tr>
                  <td style="padding-right:12px;">
                    <label class="campo-label">Rol</label>
                    <select name="rol" class="campo-input" required>
                      <option value="administrador" <?php echo $usuario_edit['rol']==='administrador'?'selected':''; ?>>Administrador</option>
                      <option value="vendedor" <?php echo $usuario_edit['rol']==='vendedor'?'selected':''; ?>>Vendedor</option>
                      <option value="almacen" <?php echo $usuario_edit['rol']==='almacen'?'selected':''; ?>>Almacén</option>
                    </select>
                  </td>
                  <td>
                    <label class="campo-label">Estado</label><br>
                    <input type="checkbox" name="activo" value="1" id="activo" <?php echo $usuario_edit['activo'] ? 'checked' : ''; ?> style="width:16px;height:16px;accent-color:#2d6a4f;">
                    <label for="activo" style="font-size:14px;cursor:pointer;">&nbsp; Usuario activo</label>
                  </td>
                </tr>
                <tr><td colspan="2" align="right" style="padding-top:8px;"><a href="usuarios.php" class="btn btn-secondary">Cancelar</a> <input type="submit" class="btn btn-primary" value="💾 Actualizar Usuario"></td></tr>
              </table>
            </form>
          </td>
        </tr>
      </table>
      <?php endif; ?>
    </td>
  </tr>
</table>
</body>
</html>