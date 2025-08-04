<?php
require_once 'conexion.php';

class CarritoModelo {
    private $conectar;

    public function __construct() {
        $conexion = new Conexion();
        $this->conectar = $conexion->conectar();
    }

    // Busca o crea un carrito activo por mesa y mozo
    public function buscarOCrearCarrito($id_usuario) {
    $id_usuario = intval($id_usuario);

    // Verifica si ya tiene un carrito activo
    $sql = "SELECT id_carrito FROM carrito WHERE id_usuario = $id_usuario";
    $resultado = mysqli_query($this->conectar, $sql);

    if ($resultado && mysqli_num_rows($resultado) > 0) {
        $fila = mysqli_fetch_assoc($resultado);
        return $fila['id_carrito'];
    }

    // Si no existe, lo crea
    $sql_insert = "INSERT INTO carrito (id_usuario) VALUES ($id_usuario)";
    if (mysqli_query($this->conectar, $sql_insert)) {
        return mysqli_insert_id($this->conectar);
    }

    return false;
}


    // Obtener productos del carrito
    public function obtenerProductos($id_carrito) {
        $id_carrito = intval($id_carrito);
        $sql = "SELECT dc.id_producto, p.nombre, dc.cantidad, dc.precio_unitario,
                       (dc.cantidad * dc.precio_unitario) AS subtotal
                FROM detalle_carrito dc
                JOIN productos p ON dc.id_producto = p.id_producto
                WHERE dc.id_carrito = $id_carrito";

        $resultado = mysqli_query($this->conectar, $sql);
        $productos = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $productos[] = $fila;
            }
        }

        return $productos;
    }

    // Vacía el carrito (se usa al confirmar el pedido)
    public function vaciarCarrito($id_carrito) {
        $id_carrito = intval($id_carrito);
        $sql = "DELETE FROM detalle_carrito WHERE id_carrito = $id_carrito";
        return mysqli_query($this->conectar, $sql);
    }
}