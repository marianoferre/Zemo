<?php
require_once 'conexion.php';

class ChangoModelo {
    private $conexion;

    public function __construct() {
        $conexion = new Conexion();
        $this->conexion = $conexion->conectar();
    }

    public function crearChango($id_cliente) {
        $stmt = $this->conexion->prepare('INSERT INTO carrito (cliente, id_usuario) VALUES (?, 1)');
        $stmt->bind_param('i', $id_cliente);
        $stmt->execute();
        $id_chango = $stmt->insert_id;
        $stmt->close();
        return $id_chango;
    }

    public function obtenerChango($id_cliente) {
        $stmt = $this->conexion->prepare('SELECT id_carrito FROM carrito WHERE cliente = ? ORDER BY id_carrito DESC LIMIT 1');
        $stmt->bind_param('i', $id_cliente);
        $stmt->execute();
        $stmt->bind_result($id_chango);
        if ($stmt->fetch()) {
            $stmt->close();
            return $id_chango;
        }
        $stmt->close();
        return null;
    }

    public function agregarProducto($id_chango, $id_producto, $cantidad, $precio_unitario) {
        $stmt = $this->conexion->prepare('INSERT INTO detalle_carrito (id_carrito, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)');
        $stmt->bind_param('iiid', $id_chango, $id_producto, $cantidad, $precio_unitario);
        $stmt->execute();
        $stmt->close();
    }

    public function actualizarProducto($id_chango, $id_producto, $cantidad) {
        $stmt = $this->conexion->prepare('UPDATE detalle_carrito SET cantidad = ? WHERE id_carrito = ? AND id_producto = ?');
        $stmt->bind_param('iii', $cantidad, $id_chango, $id_producto);
        $stmt->execute();
        $stmt->close();
    }

    public function eliminarProducto($id_chango, $id_producto) {
        $stmt = $this->conexion->prepare('DELETE FROM detalle_carrito WHERE id_carrito = ? AND id_producto = ?');
        $stmt->bind_param('ii', $id_chango, $id_producto);
        $stmt->execute();
        $stmt->close();
    }

    public function vaciarChango($id_chango) {
        $stmt = $this->conexion->prepare('DELETE FROM detalle_carrito WHERE id_carrito = ?');
        $stmt->bind_param('i', $id_chango);
        $stmt->execute();
        $stmt->close();
    }

    public function obtenerDetalle($id_chango) {
        $stmt = $this->conexion->prepare('
            SELECT d.id_producto, p.nombre, SUM(d.cantidad) as cantidad, d.precio_unitario, p.img
            FROM detalle_carrito d
            JOIN productos p ON d.id_producto = p.id_producto
            WHERE d.id_carrito = ?
            GROUP BY d.id_producto, d.precio_unitario, p.nombre, p.img
        ');
        $stmt->bind_param('i', $id_chango);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $detalle = [];
        while ($row = $resultado->fetch_assoc()) {
            $detalle[] = $row;
        }
        $stmt->close();
        return $detalle;
    }

    public function __destruct() {
        if ($this->conexion) {
            $this->conexion->close();
        }
    }
} 