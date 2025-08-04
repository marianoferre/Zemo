<?php

require_once 'conexion.php';

class UsuarioModelo {

    private $conectar;

    public function __construct(){
        $conexion = New Conexion();  
        $this->conectar =  $conexion-> conectar();
    } 

    public function verificar_usuario($nombre_usuario, $clave_plana){ 
        $stmt = $this->conectar->prepare("SELECT id_usuario, nombre, clave, rol FROM usuario WHERE nombre = ?");

        if (!$stmt) {
            error_log("Error al preparar la consulta de usuario en verificar_usuario: " . $this->conectar->error);
            return false;
        }

        $stmt->bind_param("s", $nombre_usuario);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado && $resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();

            if (password_verify($clave_plana, $usuario['clave'])) {
                $stmt->close();
                return $usuario; 
            }
        }

        if ($stmt) {
            $stmt->close();
        }
        return false; 
    }

    public function actualizar_ultima_actividad($id_usuario){
        // ATENCIÓN: Esta consulta es VULNERABLE a inyección SQL.
        // Se recomienda usar sentencias preparadas para $id_usuario.
        $consulta = "UPDATE usuario SET ultima_actividad = NOW() WHERE id_usuario = $id_usuario";
        $resultado = mysqli_query($this->conectar , $consulta);

        if ($resultado){
            return true;
        } else {
            error_log("Error al actualizar ultima_actividad para usuario ID $id_usuario: " . mysqli_error($this->conectar));
            return false;
        }
    }

    public function obtener_meseros_activos($minutos_tolerancia = 999){
        // ATENCIÓN: Esta consulta es VULNERABLE a inyección SQL.
        // Se recomienda usar sentencias preparadas para $minutos_tolerancia.
        $consulta = "SELECT id_usuario, nombre FROM usuario WHERE rol = 'mesero' AND ultima_actividad >= NOW() - INTERVAL $minutos_tolerancia MINUTE";
        $resultado = mysqli_query($this->conectar, $consulta);

        $meseros = [];
        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $meseros[] = $fila;
            }
            mysqli_free_result($resultado);
        } else {
            error_log("Error al obtener meseros activos: " . mysqli_error($this->conectar));
        }

        return $meseros;
    }

    /**
     * Verifica el usuario y devuelve un array con el estado y datos.
     * @return array ['estado' => 'ok'|'usuario_no_encontrado'|'contrasena_incorrecta', 'usuario' => array|null]
     */
    public function verificar_usuario_detallado($nombre_usuario, $clave_plana) {
        $stmt = $this->conectar->prepare("SELECT id_usuario, nombre, clave, rol FROM usuario WHERE nombre = ?");
        if (!$stmt) {
            return ['estado' => 'error', 'usuario' => null];
        }
        $stmt->bind_param("s", $nombre_usuario);
        $stmt->execute();
        $resultado = $stmt->get_result();
        if ($resultado && $resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();
            if (password_verify($clave_plana, $usuario['clave'])) {
                $stmt->close();
                return ['estado' => 'ok', 'usuario' => $usuario];
            } else {
                $stmt->close();
                return ['estado' => 'contrasena_incorrecta', 'usuario' => null];
            }
        } else {
            if ($stmt) $stmt->close();
            return ['estado' => 'usuario_no_encontrado', 'usuario' => null];
        }
    }
}
