<?php
session_start();
require_once '../modelos/DetalleCarritoModelo.php';
require_once '../modelos/CarritoModelo.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$id_carrito = isset($_POST['id_carrito']) ? intval($_POST['id_carrito']) : 0;
$id_producto = isset($_POST['id_producto']) ? intval($_POST['id_producto']) : 0;

if (!$id_carrito || !$id_producto) {
    echo json_encode(['ok' => false, 'error' => 'Faltan datos']);
    exit;
}

$detalleModelo = new DetalleCarritoModelo();
$ok = $detalleModelo->eliminarProducto($id_carrito, $id_producto);

if ($ok) {
    $carritoModelo = new CarritoModelo();
    $productos = $carritoModelo->obtenerProductos($id_carrito);
    $total = 0;
    foreach ($productos as $p) {
        $total += $p['subtotal'];
    }

    echo json_encode([
        'ok' => true,
        'productos' => $productos,
        'total' => $total
    ]);
} else {
    echo json_encode(['ok' => false, 'error' => 'No se pudo eliminar el producto']);
}