<?php

require_once '../modelos/conexion.php';

class ModeloUsuario {
    private $conectar;

    public function __construct() {
        $conexion = New Conexion();  
        $this->conectar =  $conexion-> conectar();
    }

    public function CrearUsuario($nombre, $password_hasheada, $rol) {
        $stmt = mysqli_prepare($this->conectar, "INSERT INTO usuario (nombre, clave, rol, fecha_alta) VALUES(?, ?, ?, CURRENT_TIMESTAMP)");
        if ($stmt === false) {
            error_log("Error al preparar CrearUsuario en ModeloUsuario: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "sss", $nombre, $password_hasheada, $rol);
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar CrearUsuario en ModeloUsuario: " . mysqli_error($this->conectar));
        }
        mysqli_stmt_close($stmt);
        return $success;
    }

    public function MostrarUsuarios($filtro_rol = '') { 
    $usuarios = [];
    $query = "SELECT id_usuario, nombre, rol, fecha_alta FROM usuario WHERE id_usuario != 1";
    if (!empty($filtro_rol)) {
        $roles_permitidos = ['mesero', 'cajero', 'admin'];
        if (in_array($filtro_rol, $roles_permitidos)) {
            $query .= " AND rol = '" . mysqli_real_escape_string($this->conectar, $filtro_rol) . "'"; 
        }
    }
    $query .= " ORDER BY nombre ASC"; 
    $result = mysqli_query($this->conectar, $query);
    if ($result) {
        while ($fila = mysqli_fetch_assoc($result)) {
            $usuarios[] = $fila;
        }
        mysqli_free_result($result);
    } else {
        error_log("Error al obtener usuarios en ModeloUsuario: " . mysqli_error($this->conectar));
    }
    return $usuarios;
}

    public function BuscarUsuario($id_usuario) {
        $stmt = mysqli_prepare($this->conectar, "SELECT id_usuario, nombre, rol FROM usuario WHERE id_usuario = ?");

        if ($stmt === false) {
            error_log("Error al preparar BuscarUsuario en ModeloUsuario: " . mysqli_error($this->conectar));
            return null;
        }
        mysqli_stmt_bind_param($stmt, "i", $id_usuario);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = null;
        if (mysqli_num_rows($resultado) > 0) {
            $usuario = mysqli_fetch_assoc($resultado);
        }
        mysqli_stmt_close($stmt);
        return $usuario;
    }

    public function ActualizarUsuario($id_usuario, $nombre, $rol) {
        $stmt = mysqli_prepare($this->conectar, "UPDATE usuario SET nombre = ?, rol = ? WHERE id_usuario = ?");
        if ($stmt === false) {
            error_log("Error al preparar ActualizarUsuario en ModeloUsuario: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "ssi", $nombre, $rol, $id_usuario);
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar ActualizarUsuario en ModeloUsuario: " . mysqli_error($this->conectar));
        }
        mysqli_stmt_close($stmt);
        return $success;
    }

    public function EliminarUsuario($id_usuario) {
        $stmt = mysqli_prepare($this->conectar, "DELETE FROM usuario WHERE id_usuario = ?");
        if ($stmt === false) {
            error_log("Error al preparar EliminarUsuario en ModeloUsuario: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $id_usuario);
        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log("Error al ejecutar EliminarUsuario en ModeloUsuario: " . mysqli_error($this->conectar));
            mysqli_stmt_close($stmt);
            return false;
        }
        $filas_afectadas = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        return $filas_afectadas > 0;
    }
}