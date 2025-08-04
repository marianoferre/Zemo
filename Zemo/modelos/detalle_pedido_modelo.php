<?php
require_once 'conexion.php';

class DetallePedidoModelo {

    private $conectar;

    public function __construct() {
        $conexion = new Conexion();  
        $this->conectar = $conexion->conectar();
    }

    // Obtiene los productos de un pedido real
    public function obtenerPorPedido($id_pedido) {
        $id_pedido = intval($id_pedido);

        $sql = "SELECT 
                    productos.nombre, 
                    detalle_pedidos.id_producto,
                    SUM(detalle_pedidos.cantidad) AS total_cantidad, 
                    detalle_pedidos.precio_unitario,
                    SUM(detalle_pedidos.cantidad * detalle_pedidos.precio_unitario) AS subtotal
                FROM detalle_pedidos
                JOIN productos ON detalle_pedidos.id_producto = productos.id_producto
                WHERE detalle_pedidos.id_pedidos = $id_pedido
                GROUP BY productos.nombre, detalle_pedidos.precio_unitario, detalle_pedidos.id_producto";

        $resultado = mysqli_query($this->conectar, $sql);
        $lista = [];

        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $lista[] = $fila;
            }
        }

        return $lista;
    }
}
               