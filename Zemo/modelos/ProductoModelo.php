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

    /**
     * Actualiza el stock de un producto restando la cantidad especificada
     * @param int $id_producto ID del producto
     * @param int $cantidad Cantidad a restar del stock
     * @return bool True si se actualizó correctamente, false en caso contrario
     */
    public function actualizarStock($id_producto, $cantidad) {
        $id_producto = intval($id_producto);
        $cantidad = intval($cantidad);
        
        // Verificar que el producto existe y tiene suficiente stock
        $sql_check = "SELECT stock FROM productos WHERE id_producto = $id_producto";
        $resultado_check = mysqli_query($this->conectar, $sql_check);
        
        if (!$resultado_check || mysqli_num_rows($resultado_check) === 0) {
            error_log("Error: Producto con ID $id_producto no encontrado");
            return false;
        }
        
        $fila = mysqli_fetch_assoc($resultado_check);
        $stock_actual = intval($fila['stock']);
        
        if ($stock_actual < $cantidad) {
            error_log("Error: Stock insuficiente para producto $id_producto. Stock actual: $stock_actual, Cantidad solicitada: $cantidad");
            return false;
        }
        
        // Actualizar el stock
        $nuevo_stock = $stock_actual - $cantidad;
        $sql_update = "UPDATE productos SET stock = $nuevo_stock WHERE id_producto = $id_producto";
        $resultado_update = mysqli_query($this->conectar, $sql_update);
        
        if (!$resultado_update) {
            error_log("Error al actualizar stock del producto $id_producto: " . mysqli_error($this->conectar));
            return false;
        }
        
        error_log("Stock actualizado para producto $id_producto: $stock_actual -> $nuevo_stock");
        return true;
    }

    /**
     * Verifica si un producto tiene suficiente stock
     * @param int $id_producto ID del producto
     * @param int $cantidad Cantidad requerida
     * @return bool True si hay suficiente stock, false en caso contrario
     */
    public function verificarStock($id_producto, $cantidad) {
        $id_producto = intval($id_producto);
        $cantidad = intval($cantidad);
        
        $sql = "SELECT stock FROM productos WHERE id_producto = $id_producto";
        $resultado = mysqli_query($this->conectar, $sql);
        
        if (!$resultado || mysqli_num_rows($resultado) === 0) {
            return false;
        }
        
        $fila = mysqli_fetch_assoc($resultado);
        $stock_actual = intval($fila['stock']);
        
        return $stock_actual >= $cantidad;
    }

    public function __destruct() {
        if ($this->conectar) {
            mysqli_close($this->conectar);
        }
    }
} 