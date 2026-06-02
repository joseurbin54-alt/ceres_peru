<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Si no existe la variable de sesión 'usuario_id', significa que no ha iniciado sesión
if (!isset($_SESSION['usuario_id'])) {
    // Lo redirigimos inmediatamente al login
    header("Location: login.php");
    exit();
}