<?php

require_once 'conexion.php';

class LlamadaClienteModelo {

    private $conexion;
    private $last_error;

    public function __construct() {
        $conexion = new Conexion();
        $this->conexion = $conexion->conectar();
    }

 
    public function obtener_llamadas_activas() {
        $llamadas_activas = [];
        // Seleccionamos id_mesa y el tipo de llamada (que está en la columna 'tipo_llamado')
        // Solo las llamadas con estado = 1 están activas
        $consulta = "SELECT id_mesa, tipo_llamado AS tipo_llamada FROM llamados_meseros WHERE estado = 1 ORDER BY hora_llamada ASC";
        $resultado = mysqli_query($this->conexion, $consulta);

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                // Si una mesa tiene múltiples llamadas, tomaremos la primera/más antigua por simplicidad para la alerta general
                // Si necesitas mostrar múltiples alertas por mesa, la estructura de la interfaz debería cambiar.
                if (!isset($llamadas_activas[$fila['id_mesa']])) {
                    $llamadas_activas[$fila['id_mesa']] = [
                        'tipo_llamada' => $fila['tipo_llamada']
                    ];
                }
            }
            mysqli_free_result($resultado);
        } else {
            error_log("Error al obtener llamadas activas desde la DB: " . mysqli_error($this->conexion));
        }
        
        return $llamadas_activas;
    }

    public function registrar_llamada_mesero($id_usuario, $id_mesa, $estado, $tipo_llamado) {
        if (!isset($id_mesa) || $id_mesa === null || $id_mesa === 'null' || $id_mesa === '' || strtolower($id_mesa) === 'null') {
            $consulta = "INSERT INTO llamados_meseros (id_usuario, id_mesa, estado, tipo_llamado, hora_llamada) VALUES (?, NULL, ?, ?, NOW())";
            $stmt = mysqli_prepare($this->conexion, $consulta);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iss", $id_usuario, $estado, $tipo_llamado);
            } else {
                return false;
            }
        } else {
            $consulta = "INSERT INTO llamados_meseros (id_usuario, id_mesa, estado, tipo_llamado, hora_llamada) VALUES (?, ?, ?, ?, NOW())";
            $stmt = mysqli_prepare($this->conexion, $consulta);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iiss", $id_usuario, $id_mesa, $estado, $tipo_llamado);
            } else {
                return false;
            }
        }
        $resultado = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $resultado ? true : false;
    }

    public function eliminar_llamada_mesero($id_usuario, $estado, $tipo_llamado) {
        $consulta = "DELETE FROM llamados_meseros WHERE id_usuario = ? AND estado = ? AND tipo_llamado = ?";
        $stmt = mysqli_prepare($this->conexion, $consulta);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "iss", $id_usuario, $estado, $tipo_llamado);
            $resultado = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            return $resultado;
        } else {
            error_log("Error al preparar consulta de borrado de llamada: " . mysqli_error($this->conexion));
            return false;
        }
    }

}

?>