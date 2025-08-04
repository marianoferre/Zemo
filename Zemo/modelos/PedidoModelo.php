<?php
require_once 'conexion.php';
require_once 'ChangoModelo.php';

class PedidoModelo {
    private $conexion;

    public function __construct() {
        $conexion = new Conexion();
        $this->conexion = $conexion->conectar();
    }

    /**
     * Crea un pedido a partir del chango del cliente y guarda el comentario.
     */
    public function crearPedidoDesdeChango($id_cliente, $id_mesa, $comentario = '') {
        $changoModelo = new ChangoModelo();
        $id_chango = $changoModelo->obtenerChango($id_cliente);
        if (!$id_chango) return false;
        $productos = $changoModelo->obtenerDetalle($id_chango);
        if (empty($productos)) return false;

        // Verificar stock antes de crear el pedido
        require_once 'ProductoModelo.php';
        $productoModelo = new ProductoModelo();
        
        foreach ($productos as $producto) {
            if (!$productoModelo->verificarStock($producto['id_producto'], $producto['cantidad'])) {
                error_log("Error: Stock insuficiente para producto " . $producto['id_producto'] . " en cantidad " . $producto['cantidad']);
                return false;
            }
        }

        // Calcular total
        $total = 0;
        foreach ($productos as $prod) {
            $total += $prod['cantidad'] * $prod['precio_unitario'];
        }

        // Insertar pedido
        $stmt = $this->conexion->prepare('INSERT INTO pedidos (id_usuario, id_clientes, id_mesa, estado, total, comentarios) VALUES (?, ?, ?, ?, ?, ?)');
        $id_usuario = null; // No hay usuario logueado, es cliente anonimo
        $estado = 'En preparación';
        $stmt->bind_param('iiisds', $id_usuario, $id_cliente, $id_mesa, $estado, $total, $comentario);
        $ok = $stmt->execute();
        if (!$ok) {
            $stmt->close();
            return false;
        }
        $id_pedido = $stmt->insert_id;
        $stmt->close();

        // Insertar detalles y actualizar stock
        $stmt_det = $this->conexion->prepare('INSERT INTO detalle_pedidos (id_pedidos, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
        foreach ($productos as $prod) {
            $stmt_det->bind_param('iiid', $id_pedido, $prod['id_producto'], $prod['cantidad'], $prod['precio_unitario']);
            if (!$stmt_det->execute()) {
                error_log("Error al insertar detalle del pedido: " . $stmt_det->error);
                $stmt_det->close();
                return false;
            }

            // Actualizar stock del producto
            if (!$productoModelo->actualizarStock($prod['id_producto'], $prod['cantidad'])) {
                error_log("Error al actualizar stock del producto " . $prod['id_producto']);
                $stmt_det->close();
                return false;
            }
        }
        $stmt_det->close();

        // Vaciar chango
        $changoModelo->vaciarChango($id_chango);
        return $id_pedido;
    }

    public function __destruct() {
        if ($this->conexion) {
            $this->conexion->close();
        }
    }
}