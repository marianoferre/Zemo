<?php
require_once 'conexion.php';

class MesaModelo {
    private $conectar;

    public function __construct() {
        $conexion = new Conexion();
        $this->conectar = $conexion->conectar();
    }
    
    // Obtener todas las mesas
    public function obtener_mesas() {
        $sql = "SELECT * FROM mesa ORDER BY numero_mesa ASC";
        $resultado = mysqli_query($this->conectar, $sql);
        $mesas = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $mesas[] = $fila;
            }
        }

        return $mesas;
    }

    // Obtener mesas libres
    public function obtener_mesas_libres() {
        $sql = "SELECT * FROM mesa WHERE estado = 'libre' ORDER BY numero_mesa ASC";
        $resultado = mysqli_query($this->conectar, $sql);
        $mesas = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $mesas[] = $fila;
            }
        }

        return $mesas;
    }

    // Obtener mesas ocupadas
    public function obtener_mesas_ocupadas() {
        $sql = "SELECT * FROM mesa WHERE estado = 'ocupada' ORDER BY numero_mesa ASC";
        $resultado = mysqli_query($this->conectar, $sql);
        $mesas = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $mesas[] = $fila;
            }
        }

        return $mesas;
    }
    
    // Trae las mesas asignadas a un mozo específico
    public function obtenerMesasAsignadasAlMozo($id_usuario) {
        $id_usuario = intval($id_usuario);

        $sql = "SELECT m.id, m.numero_mesa, m.estado, m.capacidad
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

    // Cambia el estado de una mesa (alias para actualizarEstadoMesa)
    public function cambiar_estado_mesa($id_mesa, $nuevo_estado) {
        return $this->actualizarEstadoMesa($id_mesa, $nuevo_estado);
    }

    // Cambia el estado de una mesa
    public function actualizarEstadoMesa($id_mesa, $nuevo_estado) {
        $id_mesa = intval($id_mesa);
        $nuevo_estado = mysqli_real_escape_string($this->conectar, $nuevo_estado);
        $sql = "UPDATE mesa SET estado = '$nuevo_estado' WHERE id = $id_mesa";
        return mysqli_query($this->conectar, $sql);
    }
}