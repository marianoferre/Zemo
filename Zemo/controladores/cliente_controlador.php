<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

require_once '../modelos/PedidoModelo.php';

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($_SESSION['id_cliente'], $_SESSION['id_mesa']) || !isset($input['accion'])) {
    echo json_encode(['ok' => false, 'error' => 'Datos incompletos']);
    exit;
}

if ($input['accion'] === 'confirmar') {
    $productos = $input['productos'] ?? [];
    $id_cliente = $_SESSION['id_cliente'];
    $id_mesa = $_SESSION['id_mesa'];

    $pedidoModelo = new PedidoModelo();
    $exito = $pedidoModelo->crearDesdeCliente($id_cliente, $id_mesa, $productos);

    if ($exito) {
        echo json_encode(['ok' => true]);
    } else {
        echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el pedido']);
    }
} else {
    echo json_encode(['ok' => false, 'error' => 'Acción no válida']);
}