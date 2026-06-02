<?php
class bd {
    var $servidor; var $usuario; var $clave; var $conexion;

    public function __construct($se, $us, $cl) {
        $this->servidor = $se; $this->usuario = $us; $this->clave = $cl;
    }

    public function conectar() {
        try {
            $this->conexion = mysqli_connect($this->servidor, $this->usuario, $this->clave);
            if (!$this->conexion) { die("Error de conexión: " . mysqli_connect_error()); }
            if (mysqli_select_db($this->conexion, "ceres_peru")) return true;
            else die("Error: No se encontró la base de datos");
        } catch (Exception $e) { die("Excepción: " . $e->getMessage()); }
        return false;
    }

    // Comprueba las credenciales del login
    public function validar_usuario($email, $password) {
        $this->conectar();
        $email = mysqli_real_escape_string($this->conexion, $email);
        $password = mysqli_real_escape_string($this->conexion, $password);
        $sql = "SELECT * FROM usuario WHERE email='$email' AND password_hash='$password' AND activo=1";
        $res = mysqli_query($this->conexion, $sql);
        if ($res && mysqli_num_rows($res) > 0) return mysqli_fetch_assoc($res);
        return false;
    }

    // Verifica correo y registra el token temporal
    public function registrar_token_recuperacion($email, $token) {
        $this->conectar();
        $email = mysqli_real_escape_string($this->conexion, $email);
        
        // Primero verificamos si el usuario de verdad existe
        $check = mysqli_query($this->conexion, "SELECT id FROM usuario WHERE email='$email' AND activo=1");
        if (mysqli_num_rows($check) == 0) return false;

        $sql = "UPDATE usuario SET token_recuperacion='$token' WHERE email='$email'";
        return mysqli_query($this->conexion, $sql);
    }

    // Lista general con soporte para filtros de busqueda
    public function listar_usuarios($buscar = '') {
        $this->conectar();
        $where = '';
        if ($buscar != '') {
            $buscar = mysqli_real_escape_string($this->conexion, $buscar);
            $where = "WHERE nombre LIKE '%$buscar%' OR apellido LIKE '%$buscar%' OR email LIKE '%$buscar%'";
        }
        $sql = "SELECT * FROM usuario $where ORDER BY id ASC";
        $res = mysqli_query($this->conexion, $sql);
        $lista = [];
        if ($res) { while ($fila = mysqli_fetch_assoc($res)) $lista[] = $fila; }
        return $lista;
    }

    // Trae los datos de un usuario especifico
    public function obtener_usuario($id) {
        $this->conectar();
        $id = intval($id);
        $sql = "SELECT * FROM usuario WHERE id=$id";
        $res = mysqli_query($this->conexion, $sql);
        if ($res) return mysqli_fetch_assoc($res);
        return null;
    }

    // Guarda un usuario nuevo
    public function crear_usuario($nombre, $apellido, $email, $password, $rol) {
        $this->conectar();
        $nombre = mysqli_real_escape_string($this->conexion, $nombre);
        $apellido = mysqli_real_escape_string($this->conexion, $apellido);
        $email = mysqli_real_escape_string($this->conexion, $email);
        $password = mysqli_real_escape_string($this->conexion, $password);
        $rol = mysqli_real_escape_string($this->conexion, $rol);
        $sql = "INSERT INTO usuario (nombre, apellido, email, password_hash, rol, activo) VALUES ('$nombre','$apellido','$email','$password','$rol',1)";
        return mysqli_query($this->conexion, $sql);
    }

    // Actualiza los datos editados
    public function actualizar_usuario($id, $nombre, $apellido, $email, $rol, $activo) {
        $this->conectar();
        $id = intval($id);
        $nombre = mysqli_real_escape_string($this->conexion, $nombre);
        $apellido = mysqli_real_escape_string($this->conexion, $apellido);
        $email = mysqli_real_escape_string($this->conexion, $email);
        $rol = mysqli_real_escape_string($this->conexion, $rol);
        $activo = intval($activo);
        $sql = "UPDATE usuario SET nombre='$nombre', apellido='$apellido', email='$email', rol='$rol', activo=$activo WHERE id=$id";
        return mysqli_query($this->conexion, $sql);
    }

    // Desactivacion (Eliminado logico)
    public function eliminar_usuario($id) {
        $this->conectar();
        $id = intval($id);
        $sql = "UPDATE usuario SET activo=0 WHERE id=$id";
        return mysqli_query($this->conexion, $sql);
    }
    // Validar (no correo repetidos)
    public function existe_correo($email) {
        $this->conectar();
        $email = mysqli_real_escape_string($this->conexion, trim($email));
        $sql = "SELECT id FROM usuario WHERE email='$email'";
        $res = mysqli_query($this->conexion, $sql);
        return ($res && mysqli_num_rows($res) > 0);
    }
}
?>