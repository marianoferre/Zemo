<?php
require_once 'conexion.php';

class ProductoModelo {
    private $conectar;

    public function __construct() {
        $conexion = new Conexion();
        $this->conectar = $conexion->conectar();
    }

    public function obtenerTodos() {
        $sql = "SELECT * FROM productos ORDER BY nombre ASC";
        $resultado = mysqli_query($this->conectar, $sql);
        $productos = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $productos[] = $fila;
            }
        }

        return $productos;
    }

    public function obtenerCategorias() {
    $sql = "SELECT DISTINCT categoria FROM productos ORDER BY categoria";
    $resultado = mysqli_query($this->conectar, $sql);
    $categorias = [];

    if ($resultado) {
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $categorias[] = $fila['categoria'];
        }
    }

    return $categorias;
}

}