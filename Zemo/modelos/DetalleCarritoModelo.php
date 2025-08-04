<?php
require_once 'conexion.php';

class DetalleCarritoModelo {
    private $conectar;

    public function __construct() {
        $conexion = new Conexion();
        $this->conectar = $conexion->conectar();
    }

    public function sumarCantidad($id_carrito, $id_producto) {
        $id_carrito = intval($id_carrito);
        $id_producto = intval($id_producto);

        // Primero verificar si el producto ya existe en el carrito
        $sql_check = "SELECT cantidad FROM detalle_carrito WHERE id_carrito = $id_carrito AND id_producto = $id_producto";
        $result_check = mysqli_query($this->conectar, $sql_check);

        if ($result_check && mysqli_num_rows($result_check) > 0) {
            // El producto ya existe, incrementar cantidad
            $sql = "UPDATE detalle_carrito 
                    SET cantidad = cantidad + 1 
                    WHERE id_carrito = $id_carrito AND id_producto = $id_producto";
        } else {
            // El producto no existe, agregarlo con cantidad 1
            // Primero obtener el precio del producto
            $sql_precio = "SELECT precio FROM productos WHERE id_producto = $id_producto";
            $result_precio = mysqli_query($this->conectar, $sql_precio);
            
            if ($result_precio && mysqli_num_rows($result_precio) > 0) {
                $precio = mysqli_fetch_assoc($result_precio)['precio'];
                $sql = "INSERT INTO detalle_carrito (id_carrito, id_producto, cantidad, precio_unitario) 
                        VALUES ($id_carrito, $id_producto, 1, $precio)";
            } else {
                return false; // No se pudo obtener el precio del producto
            }
        }

        return mysqli_query($this->conectar, $sql);
    }

    public function restarCantidad($id_carrito, $id_producto) {
        $id_carrito = intval($id_carrito);
        $id_producto = intval($id_producto);

        // Primero verificar la cantidad actual
        $sql_check = "SELECT cantidad FROM detalle_carrito WHERE id_carrito = $id_carrito AND id_producto = $id_producto";
        $result_check = mysqli_query($this->conectar, $sql_check);

        if ($result_check && mysqli_num_rows($result_check) > 0) {
            $fila = mysqli_fetch_assoc($result_check);
            $cantidad_actual = intval($fila['cantidad']);

            if ($cantidad_actual > 1) {
                // Si hay más de 1, restar 1
                $sql = "UPDATE detalle_carrito 
                        SET cantidad = cantidad - 1 
                        WHERE id_carrito = $id_carrito AND id_producto = $id_producto";
            } else {
                // Si solo hay 1, eliminar el producto
                $sql = "DELETE FROM detalle_carrito 
                        WHERE id_carrito = $id_carrito AND id_producto = $id_producto";
            }

            return mysqli_query($this->conectar, $sql);
        }

        return false;
    }

    public function eliminarProducto($id_carrito, $id_producto) {
        $id_carrito = intval($id_carrito);
        $id_producto = intval($id_producto);

        $sql = "DELETE FROM detalle_carrito 
                WHERE id_carrito = $id_carrito AND id_producto = $id_producto";

        return mysqli_query($this->conectar, $sql);
    }
}  