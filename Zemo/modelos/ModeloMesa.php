<?php

require_once '../modelos/conexion.php';

class ModeloMesa {
    private $conectar;

    public function __construct() {
        $conexion = New Conexion();  
        $this->conectar =  $conexion-> conectar();
    }

    public function MostrarMesas() {
        $mesas = [];
        $result = mysqli_query($this->conectar, "SELECT id, numero_mesa, capacidad, estado FROM mesa ORDER BY numero_mesa");
        if ($result) {
            while ($fila = mysqli_fetch_assoc($result)) {
                $mesas[] = $fila;
            }
            mysqli_free_result($result);
        } else {
            error_log("Error al obtener mesas en ModeloMesa: " . mysqli_error($this->conectar));
        }
        return $mesas;
    }

    public function CrearMesa($numero_mesa, $capacidad, $estado) {
        $stmt = mysqli_prepare($this->conectar, "INSERT INTO mesa (numero_mesa, capacidad, estado) VALUES (?, ?, ?)");
        if ($stmt === false) {
            error_log("Error al preparar CrearMesa en ModeloMesa: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "iis", $numero_mesa, $capacidad, $estado); 
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar CrearMesa en ModeloMesa: " . mysqli_error($this->conectar));
        }
        mysqli_stmt_close($stmt);
        return $success;
    }

    public function BuscarMesa($id) {
        $stmt = mysqli_prepare($this->conectar, "SELECT id, numero_mesa, capacidad, estado FROM mesa WHERE id = ?");
        if ($stmt === false) {
            error_log("Error al preparar BuscarMesa en ModeloMesa: " . mysqli_error($this->conectar));
            return null;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $mesa = null;
        if (mysqli_num_rows($resultado) > 0) {
            $mesa = mysqli_fetch_assoc($resultado);
        }
        mysqli_stmt_close($stmt);
        return $mesa;
    }

    public function ActualizarMesa($id, $numero_mesa, $capacidad) { 
        $stmt = mysqli_prepare($this->conectar, "UPDATE mesa SET numero_mesa = ?, capacidad = ? WHERE id = ?");
        if ($stmt === false) {
            error_log("Error al preparar ActualizarMesa en ModeloMesa: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "iii", $numero_mesa, $capacidad, $id); 
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar ActualizarMesa en ModeloMesa: " . mysqli_error($this->conectar));
        }
        mysqli_stmt_close($stmt);
        return $success;
    }
    
    public function EliminarMesa($id) {
        $stmt = mysqli_prepare($this->conectar, "DELETE FROM mesa WHERE id = ?");
        if ($stmt === false) {
            error_log("Error al preparar EliminarMesa en ModeloMesa: " . mysqli_error($this->conectar));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        $success = mysqli_stmt_execute($stmt);
        if (!$success) {
            error_log("Error al ejecutar EliminarMesa en ModeloMesa: " . mysqli_error($this->conectar));
            mysqli_stmt_close($stmt);
            return false;
        }
        $filas_afectadas = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return $filas_afectadas > 0;
    }

    public function obtenerMesasAsignadasAlMozo($id_usuario) {
        $id_usuario = intval($id_usuario);

        $sql = "SELECT m.id, m.estado, m.capacidad
                FROM mesa m
                JOIN asignaciones_meseros mu ON m.id = mu.id_mesa
                WHERE mu.id_usuario = $id_usuario";

        $resultado = mysqli_query($this->conectar, $sql);
        $mesas = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $mesas[] = $fila;
            }

            return $mesas;
        }
    }    
}
?>